"""Focused encrypted invitation, password recovery, lockout and authorization checks."""
import os,json,http.cookiejar,urllib.request,urllib.error,subprocess
from pathlib import Path
BASE=os.environ['COOPVOTE_TEST_URL'];ROOT=Path(__file__).resolve().parents[2]
assert os.environ['COOPVOTE_ENV']=='test' and BASE.startswith('http://127.0.0.1:')
checks=[]
def check(name,ok):
 checks.append({'name':name,'passed':bool(ok)})
 if not ok:raise AssertionError(name)
def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def api(c,route,data=None,method=None,status=200):
 req=urllib.request.Request(BASE+'?r='+route,data=None if data is None else json.dumps(data).encode(),method=method or ('POST' if data is not None else 'GET'),headers={'Content-Type':'application/json'})
 try:r=c.open(req,timeout=30)
 except urllib.error.HTTPError as e:r=e
 body=json.loads(r.read());check((method or req.method)+' '+route+' status '+str(status),r.status==status);return body
def fixture(code):
 script="require 'includes/helpers.php';require 'includes/field-migration.php';if(DB_NAME!=='coopvote_test'||!str_starts_with(DB_SETTINGS['socket'],'/tmp/coopvote-db-tests-'))exit(1);"+code
 r=subprocess.run(['php','-r',script],cwd=ROOT,capture_output=True,text=True,check=True)
 return json.loads(r.stdout)
admin,anon=client(),client()
api(admin,'auth/login',{'username':'testadmin','password':'EndpointTest9!'})
created=api(admin,'management/accounts',{'name':'Synthetic Encrypted Officer','username':'encryptedofficer','email':'encryptedofficer@example.test','responsibilities':[]},status=201)
uid=int(created['id']);check('Invitation sent only to synthetic capture',created['mailSent'] is True)
jobs=[json.loads(s) for s in Path(os.environ['COOPVOTE_OFFICER_TEST_OUTBOX']).read_text().splitlines()]
token=next(j['url'].split('#token=')[1] for j in reversed(jobs) if j['id']==uid)
check('Invitation response contains no activation token',token not in json.dumps(created))
api(anon,'auth/officer-verification',{'action':'inspect','token':token})
api(anon,'auth/officer-verification',{'action':'complete','token':token,'password':'EncryptedOfficer9!','confirmPassword':'EncryptedOfficer9!'})
api(anon,'auth/officer-verification',{'action':'complete','token':token,'password':'EncryptedOfficer9!','confirmPassword':'EncryptedOfficer9!'},status=400)
officer=client();api(officer,'auth/login',{'username':'ENCRYPTEDOFFICER','password':'EncryptedOfficer9!'})
api(officer,'security',status=403)
api(officer,'security/logs/export',status=403)
api(officer,'management/accounts',status=403)
raw=fixture("$r=field_raw_connection()->query('SELECT username,email,password_hash FROM users WHERE user_id="+str(uid)+"')->fetch();echo json_encode(['email_encrypted'=>str_starts_with($r['email'],'CVF1|'),'username_encrypted'=>str_starts_with($r['username'],'CVF1|'),'password_is_hash'=>password_verify('EncryptedOfficer9!',$r['password_hash'])&&$r['password_hash']!=='EncryptedOfficer9!']);")
for name,value in raw.items():check(name,value)
api(anon,'auth/password-recovery',{'action':'request','email':'encryptedofficer@example.test'})
jobs=[json.loads(s) for s in Path(os.environ['COOPVOTE_RECOVERY_TEST_OUTBOX']).read_text().splitlines()]
reset=next(j['url'].split('#token=')[1] for j in reversed(jobs) if j['id']==uid)
api(anon,'auth/password-recovery',{'action':'inspect','token':reset})
api(anon,'auth/password-recovery',{'action':'complete','token':reset,'password':'RecoveredOfficer9!','confirmPassword':'RecoveredOfficer9!'})
api(officer,'auth/me',status=401)
api(anon,'auth/password-recovery',{'action':'inspect','token':reset},status=400)
fresh=client();api(fresh,'auth/login',{'username':'encryptedofficer@example.test','password':'RecoveredOfficer9!'})
api(fresh,'auth/logout',{})
api(fresh,'auth/me',status=401)
for _ in range(5):api(anon,'auth/login',{'username':'encryptedofficer','password':'IncorrectPassword9!'},status=401)
locked=api(anon,'auth/login',{'username':'encryptedofficer','password':'RecoveredOfficer9!'},status=401)
check('Correct password temporarily denied after five failed attempts','failed attempts' in locked.get('error','').lower())
state=fixture("$r=field_raw_connection()->query('SELECT lockout_count,locked_until>NOW() AS locked FROM users WHERE user_id="+str(uid)+"')->fetch();echo json_encode($r);")
check('Five failures recorded a temporary account lock',int(state['lockout_count'])==1 and int(state['locked'])==1)
# Advance only the synthetic account's lock deadline; do not sleep or weaken production policy.
fixture("db()->exec('UPDATE users SET locked_until=DATE_SUB(NOW(),INTERVAL 1 SECOND) WHERE user_id="+str(uid)+"');echo 'true';")
api(fresh,'auth/login',{'username':'encryptedofficer','password':'RecoveredOfficer9!'})
api(fresh,'auth/logout',{})
logs=api(admin,'security')
check('Admin security logs remain readable after encrypted lockout',isinstance(logs,dict))
scan=fixture('echo json_encode(field_storage_scan(field_raw_connection()));')
check('No protected plaintext or authentication/index failures after security workflows',sum(scan.values())==0)
output=Path(os.environ['COOPVOTE_TEST_RESULTS']).parent/'field-security.json';output.write_text(json.dumps({'passed':len(checks),'checks':checks},indent=2))
print(str(len(checks))+' encrypted invitation/recovery/lockout/authorization checks PASS',flush=True)
