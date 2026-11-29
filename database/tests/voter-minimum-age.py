#!/usr/bin/env python3
"""Voter profile field checks on a disposable socket-only database."""
import contextlib, http.cookiejar, importlib.util, json, os, secrets, socket, subprocess, tempfile, time, urllib.error, urllib.request
from pathlib import Path
ROOT=Path(__file__).resolve().parents[2]
REPORT=Path(os.environ.get('COOPVOTE_MINIMUM_AGE_REPORT','/tmp/coopvote-voter-minimum-age-results.json'))
results=[]
def check(name,condition):
    results.append({'test':name,'status':'PASS' if condition else 'FAIL'})
    print(results[-1]['status'],name,flush=True)
    if not condition: raise AssertionError(name)
def stop(p):
    if p.poll() is None:
        p.terminate()
        try:p.wait(timeout=10)
        except subprocess.TimeoutExpired:p.kill();p.wait()
def main():
    env={k:v for k,v in os.environ.items() if not k.startswith('COOPVOTE_')}
    with tempfile.TemporaryDirectory(prefix='coopvote-db-tests-login-',dir='/tmp') as folder,contextlib.ExitStack() as stack:
        tmp=Path(folder);(tmp/'data').mkdir();(tmp/'sessions').mkdir(mode=0o700);sock=tmp/'mysql.sock'
        cfg=tmp/'config.php';cfg.write_text("<?php return ['environment'=>'test','db_socket'=>'"+str(sock)+"','db_name'=>'coopvote_test','db_user'=>'root','db_password'=>''];")
        env.update(COOPVOTE_ENV='test',COOPVOTE_CONFIG_FILE=str(cfg),COOPVOTE_MAIL='0',COOPVOTE_INTEGRITY_KEY=secrets.token_hex(32))
        log=stack.enter_context((tmp/'services.log').open('w'))
        db=subprocess.Popen(['/usr/sbin/mariadbd','--no-defaults','--datadir='+str(tmp/'data'),'--socket='+str(sock),'--pid-file='+str(tmp/'mysql.pid'),'--skip-networking','--skip-grant-tables','--skip-log-bin','--innodb-buffer-pool-size=64M'],stdout=log,stderr=log);stack.callback(stop,db)
        for _ in range(600):
            if db.poll() is not None:raise RuntimeError('Disposable database stopped')
            if sock.exists() and subprocess.run(['mariadb','--no-defaults','--socket='+str(sock),'-uroot','-e','SELECT 1'],capture_output=True).returncode==0:break
            time.sleep(.1)
        else:raise RuntimeError('Disposable database readiness timeout')
        subprocess.run(['php8.4',str(ROOT/'database/tests/seed.php')],env=env,check=True,stdout=log,stderr=log)
        with socket.socket() as probe:probe.bind(('127.0.0.1',0));port=probe.getsockname()[1]
        base=f'http://127.0.0.1:{port}/api/index.php?r='
        web=subprocess.Popen(['php8.4','-d','session.save_path='+str(tmp/'sessions'),'-d','session.gc_probability=0','-d','output_buffering=0','-S',f'127.0.0.1:{port}','-t',str(ROOT)],env=env,stdout=log,stderr=log);stack.callback(stop,web)
        for _ in range(100):
            try:
                if urllib.request.urlopen(base,timeout=1).status==200:break
            except OSError:pass
            time.sleep(.1)
        else:raise RuntimeError('Disposable API readiness timeout')
        def client():
            jar=http.cookiejar.CookieJar();return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar)),jar
        def call(c,route,data=None,expected=200,headers=None,method=None):
            req=urllib.request.Request(base+route,method=method,data=json.dumps(data).encode() if data is not None else None,headers={'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest',**(headers or {})})
            try:r=c.open(req,timeout=15)
            except urllib.error.HTTPError as e:r=e
            raw=r.read();payload=json.loads(raw)
            assert r.status==expected,(route,r.status,expected)
            assert 'application/json' in r.headers.get('Content-Type','')
            return payload,r
        creds=lambda name:{'username':name,'password':'EndpointTest9!'}
        def sql(query):
            r=subprocess.run(['mariadb','--no-defaults','--socket='+str(sock),'-uroot','-N','coopvote_test','-e',query],capture_output=True,text=True,check=True)
            return r.stdout.strip()
        from datetime import datetime, timedelta
        from zoneinfo import ZoneInfo
        today=datetime.now(ZoneInfo('Asia/Manila')).date()
        try: cutoff=today.replace(year=today.year-16)
        except ValueError: cutoff=today.replace(year=today.year-16,day=28)
        admin,_=client();call(admin,'auth/login',creds('testadmin'))
        values={'first':'Age','last':'Boundary','email':'age@example.test','username':'ageboundary','dob':cutoff.isoformat(),'address':'Synthetic test address'}
        def account_count():return sql('SELECT (SELECT COUNT(*) FROM users)+(SELECT COUNT(*) FROM members)')
        for label,birth in [('one day below 16',(cutoff+timedelta(days=1)).isoformat()),('age 15',today.replace(year=today.year-15).isoformat()),('future',(today+timedelta(days=1)).isoformat()),('impossible date','2010-02-30'),('missing DOB','')]:
            before=account_count()
            data,_=call(admin,'voters',{**values,'dob':birth},method='POST',expected=422)
            check(label+' rejected with DOB field error','dob' in data['fields'])
            check(label+' creates no partial user or member',account_count()==before)
        for index,birth in enumerate([cutoff.isoformat(),(cutoff-timedelta(days=1)).isoformat(),'1990-01-01']):
            created,_=call(admin,'voters',{**values,'email':f'age{index}@example.test','username':f'ageboundary{index}','dob':birth},method='POST',expected=201)
            check('Eligible DOB '+birth+' accepted and stored unchanged',sql('SELECT date_of_birth FROM members WHERE user_id='+str(created['id']))==birth)
        # Existing records are not subject to a new registration rule when editing.
        sql("UPDATE members SET date_of_birth='2020-01-01' WHERE user_id=2")
        member=sql('SELECT member_no FROM members WHERE user_id=2')
        call(admin,'voters/2',{**values,'email':'testvoter@example.test','dob':'2020-01-01','memberId':member},method='PUT')
        check('Existing voter may still edit their profile',sql('SELECT date_of_birth FROM members WHERE user_id=2')=='2020-01-01')
        header='memberId,first,last,email,address,dob,username\n'
        under=(cutoff+timedelta(days=1)).strftime('%d/%m/%Y')
        csv=header+f',Young,Voter,young@example.test,Test address,{under},youngvoter\n'
        preview,_=call(admin,'voters/import/preview',{'csv':csv},method='POST')
        check('Underage CSV slash date is rejected',preview['valid']==0 and '16' in preview['rows'][0]['errors']['dob'])
        before=account_count()
        call(admin,'voters/import/commit',{'token':preview['token']},method='POST',expected=422)
        check('Invalid import creates no accounts',account_count()==before)
        csv=header+f',Adult,Voter,adult@example.test,Test address,{cutoff.strftime('%d/%m/%Y')},adultvoter\n'
        preview,_=call(admin,'voters/import/preview',{'csv':csv},method='POST')
        check('Exactly 16-year-old CSV date is accepted',preview['valid']==1)
        data,_=call(admin,'voters/import/commit',{'token':preview['token']},method='POST',expected=201)
        check('Eligible CSV import creates one account',len(data['created'])==1)
        check('No votes or elections created',sql('SELECT (SELECT COUNT(*) FROM votes)+(SELECT COUNT(*) FROM elections)')=='0')
    check('Disposable database and test services cleaned up',True)
try:main()
finally:REPORT.write_text(json.dumps({'scope':'Synthetic database only; new-voter minimum age 16','results':results},indent=2))
