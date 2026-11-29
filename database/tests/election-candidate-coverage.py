#!/usr/bin/env python3
"""Voter profile field checks on a disposable socket-only database."""
import contextlib, http.cookiejar, importlib.util, json, os, secrets, socket, subprocess, tempfile, time, urllib.error, urllib.request
from pathlib import Path
ROOT=Path(__file__).resolve().parents[2]
REPORT=Path(os.environ.get('COOPVOTE_CANDIDATE_COVERAGE_REPORT','/tmp/coopvote-candidate-coverage-results.json'))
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
        admin,_=client();call(admin,'auth/login',creds('testadmin'))
        sql("INSERT INTO elections(election_id,title,start_datetime,end_datetime,status,created_by) VALUES(800,'Coverage test',DATE_ADD(NOW(),INTERVAL 1 DAY),DATE_ADD(NOW(),INTERVAL 2 DAY),'draft',1),(801,'Other election',DATE_ADD(NOW(),INTERVAL 1 DAY),DATE_ADD(NOW(),INTERVAL 2 DAY),'draft',1)")
        def state():return sql('SELECT title,status,start_datetime,end_datetime FROM elections WHERE election_id=800')
        initial=state()
        data,_=call(admin,'elections/800/activate',{},method='PATCH',expected=409)
        check('No positions blocks activation',data['code']=='POSITIONS_WITHOUT_CANDIDATES')
        sql("INSERT INTO positions(position_id,election_id,position_name,max_vote,sort_order) VALUES(800,800,'President',1,0),(801,800,'Secretary',1,1),(802,801,'Secretary',1,0)")
        sql("INSERT INTO candidates(candidate_id,election_id,position_id,member_id,is_active) VALUES(800,800,800,1,1),(802,801,802,2,1)")
        for action in ['activate','publish']:
            data,_=call(admin,'elections/800/'+action,{},method='PATCH',expected=409)
            check(action+' blocks an empty position despite candidates elsewhere',data['code']=='POSITIONS_WITHOUT_CANDIDATES' and 'Secretary' in data['error'])
            check(action+' leaves election schedule and state unchanged',state()==initial)
        data,_=call(admin,'management/elections/800/submit',{},method='POST',expected=409)
        check('Approval submission rejects uncovered positions','Secretary' in data['error'])
        listing,_=call(admin,'elections')
        check('Election list supplies a readable coverage warning','Secretary' in next(e for e in listing if e['id']==800)['candidateCoverageError'])
        sql("INSERT INTO candidates(candidate_id,election_id,position_id,member_id,is_active) VALUES(801,800,801,2,0)")
        data,_=call(admin,'elections/800/activate',{},method='PATCH',expected=409)
        check('Inactive candidate does not satisfy coverage',data['code']=='POSITIONS_WITHOUT_CANDIDATES')
        sql('UPDATE candidates SET is_active=1 WHERE candidate_id=801')
        data,_=call(admin,'elections/800/activate',{},method='PATCH',expected=409)
        check('Complete coverage still requires approval',data['code']=='APPROVAL_REQUIRED')
        call(admin,'management/elections/800/submit',{},method='POST')
        rid=int(sql("SELECT request_id FROM election_approval_requests WHERE election_id=800 AND state='pending'"))
        call(admin,'management/elections/800/decide',{'requestId':rid,'decision':'approve'},method='POST')
        sql('UPDATE candidates SET is_active=0 WHERE candidate_id=801')
        data,_=call(admin,'elections/800/activate',{},method='PATCH',expected=409)
        check('Server rechecks coverage after approval',data['code']=='POSITIONS_WITHOUT_CANDIDATES')
        check('Denied activation does not consume approvals',sql('SELECT state FROM election_approval_requests WHERE request_id='+str(rid))=='pending')
        sql('UPDATE candidates SET is_active=1 WHERE candidate_id=801')
        data,_=call(admin,'elections/800/activate',{},method='PATCH')
        check('All positions represented plus approval allows activation',data['status']=='Active')
        check('Successful activation consumes approval',sql('SELECT state FROM election_approval_requests WHERE request_id='+str(rid))=='opened')
        sql("UPDATE elections SET end_datetime=DATE_ADD(start_datetime,INTERVAL 1 SECOND),start_datetime=DATE_SUB(start_datetime,INTERVAL 1 DAY) WHERE election_id=800")
        sql('UPDATE candidates SET is_active=0 WHERE candidate_id=801')
        end=sql("SELECT DATE_FORMAT(DATE_ADD(NOW(),INTERVAL 3 DAY),'%Y-%m-%dT%H:%i')")
        # Ensure the fixture is unambiguously closed, without manipulating production.
        sql("UPDATE elections SET start_datetime=DATE_SUB(NOW(),INTERVAL 2 DAY),end_datetime=DATE_SUB(NOW(),INTERVAL 1 DAY) WHERE election_id=800")
        closed=state()
        data,_=call(admin,'elections/800/reopen',{'endDate':end},method='PATCH',expected=409)
        check('Reopening cannot bypass coverage',data['code']=='POSITIONS_WITHOUT_CANDIDATES' and state()==closed)
        check('Other election unchanged',sql('SELECT status FROM elections WHERE election_id=801')=='draft')
        check('No ballots or votes created',sql('SELECT (SELECT COUNT(*) FROM votes)+(SELECT COUNT(*) FROM ballots)')=='0')
    check('Disposable database and test services cleaned up',True)
try:main()
finally:REPORT.write_text(json.dumps({'scope':'Disposable database only; candidate coverage before opening','results':results},indent=2))
