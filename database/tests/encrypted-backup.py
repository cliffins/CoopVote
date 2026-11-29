"""Actual encrypted download, fail-closed behavior, CLI recovery and separate restore."""
import os,json,subprocess,tempfile,urllib.request,urllib.error,urllib.parse,http.cookiejar
from pathlib import Path
ROOT=Path(__file__).resolve().parents[2];BASE=os.environ['COOPVOTE_TEST_URL'];assert urllib.parse.urlparse(BASE).hostname=='127.0.0.1'
OUT=Path(os.environ['COOPVOTE_TEST_RESULTS']).parent
checks=[]
def check(ok,name):
 assert ok,name
 checks.append(name)
def run(args,ok=True):
 p=subprocess.run(args,cwd=ROOT,capture_output=True,text=True)
 check((p.returncode==0)==ok,'command '+str(args[1])+(' success' if ok else ' rejected'))
 return p
admin=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
voter=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
anon=urllib.request.build_opener()
def req(who,route,data={},expected=200):
 r=urllib.request.Request(BASE+'?r='+route,data=json.dumps(data).encode(),headers={'Content-Type':'application/json'})
 try:response=who.open(r,timeout=140)
 except urllib.error.HTTPError as e:response=e
 body=response.read();check(response.status==expected,route+' status '+str(expected));return body,response.headers
for c,name in [(admin,'testadmin'),(voter,'testvoter')]:req(c,'auth/login',{'username':name,'password':'EndpointTest9!'})
req(anon,'security/backup',expected=401);req(voter,'security/backup',expected=403)
key=Path(os.environ['COOPVOTE_BACKUP_KEY_FILE']);saved=key.read_bytes();key.unlink()
try:
 body,headers=req(admin,'security/backup',expected=503)
 check(b'Contact the hosting administrator' in body and b'CREATE TABLE' not in body and str(key).encode() not in body,'missing key fails closed with safe error')
finally:key.write_bytes(saved);key.chmod(0o600)
key.chmod(0o644)
try:req(admin,'security/backup',expected=503)
finally:key.chmod(0o600)
crypto=run(['php',str(ROOT/'database/tests/backup-crypto.php')])
(OUT/'crypto-checks.txt').write_text(crypto.stdout)
fixture=str(ROOT/'database/tests/security-backup-fixture.php');tool=str(ROOT/'tools/backup-archive.php')
run(['php',fixture,'restrict-admin'])
try:req(admin,'security/backup',expected=403)
finally:run(['php',fixture,'unrestrict-admin'])
run(['php',fixture,'seed']);run(['php',fixture,'snapshot'])
body,headers=req(admin,'security/backup')
check(headers['Content-Type']=='application/vnd.coopvote.backup','encrypted media type')
check('.cvbackup' in headers['Content-Disposition'],'encrypted filename')
check('no-store' in headers['Cache-Control'],'non-cacheable download')
check(body.startswith(b'CVBACKUP2\n') and b'CREATE TABLE' not in body and b'testadmin' not in body,'download is ciphertext')
with tempfile.TemporaryDirectory(prefix='coopvote-recovery-',dir='/tmp') as folder:
 t=Path(folder);archive=t/'database.cvbackup';archive.write_bytes(body)
 args=['php',tool,'--key='+str(key),'--input='+str(archive)]
 run(args+['--mode=verify'])
 sql=t/'restore.sql';run(args+['--mode=decrypt','--output='+str(sql)])
 check(sql.stat().st_mode&0o777==0o600,'recovered SQL private permissions')
 run(['php',fixture,'restore',str(sql)]);run(['php',fixture,'verify'])
 check(True,'decrypted web backup restores every table plus binary Unicode view routine trigger event')
 run(args+['--mode=decrypt','--output='+str(sql)],ok=False)
 wrong=t/'wrong.key';wrong.write_text('00'*32);wrong.chmod(0o600)
 run(['php',tool,'--mode=decrypt','--key='+str(wrong),'--input='+str(archive),'--output='+str(t/'bad.sql')],ok=False)
 check(not (t/'bad.sql').exists(),'wrong key creates no output')
 archive.write_bytes(body[:-1]);run(args+['--mode=decrypt','--output='+str(t/'bad.sql')],ok=False)
 check(not (t/'bad.sql').exists(),'truncated archive creates no output')
 # Independent CLI maintenance backup path, no web response involved.
 maintenance=t/'maintenance';maintenance.mkdir(mode=0o700)
 run(['php',fixture,'snapshot'])
 run(['php',str(ROOT/'tools/nfr19-backup.php'),'--mode=create','--directory='+str(maintenance)])
 m=maintenance/'database.cvbackup';check(m.exists() and not (maintenance/'database.sql').exists(),'maintenance produces encrypted archive only')
 run(['php',tool,'--mode=verify','--key='+str(key),'--input='+str(m)])
 run(['php',tool,'--mode=decrypt','--key='+str(key),'--input='+str(m),'--output='+str(t/'maintenance.sql')])
 run(['php',fixture,'reset-restore']);run(['php',fixture,'restore',str(t/'maintenance.sql')]);run(['php',fixture,'verify'])
 check(True,'maintenance archive restores every table and stored schema object')
 run(['php',tool,'--mode=keygen','--key='+str(t/'new.key')]);run(['php',tool,'--mode=keygen','--key='+str(t/'new.key')],ok=False)
 check((t/'new.key').stat().st_mode&0o777==0o600,'new recovery key permissions')
 run(['php',tool,'--mode=encrypt','--key='+str(t/'new.key'),'--input='+str(sql),'--output='+str(t/'repacked.cvbackup')])
 run(['php',tool,'--mode=verify','--key='+str(t/'new.key'),'--input='+str(t/'repacked.cvbackup')])
(OUT/'encrypted-backup-results.json').write_text(json.dumps({'passed':len(checks),'checks':checks,'scope':'synthetic isolated database; actual encrypted web and CLI artifacts; independent restored database'},indent=2))
print(f'Encrypted backup integration: {len(checks)} checks PASS; separate database restore matches source.')
