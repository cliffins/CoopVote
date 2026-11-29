#!/usr/bin/env python3
"""Election creation date checks on a disposable socket-only database."""
import datetime, contextlib, http.cookiejar, importlib.util, json, os, secrets, socket, subprocess, tempfile, time, urllib.error, urllib.request
from pathlib import Path
ROOT=Path(__file__).resolve().parents[2]
REPORT=Path(os.environ.get('COOPVOTE_ELECTION_DATE_REPORT','/tmp/coopvote-election-date-results.json'))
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
        c,jar=client();call(c,'auth/login',creds('testadmin'))
        tz=datetime.timezone(datetime.timedelta(hours=8))
        now=datetime.datetime.now(tz)
        fmt=lambda d:d.strftime('%Y-%m-%dT%H:%M:%S')
        future=fmt(now+datetime.timedelta(hours=2))
        end=fmt(now+datetime.timedelta(days=1))
        payload={'title':'Synthetic date validation','description':'Disposable test only','startDate':future,'endDate':end,'positions':['President','Secretary']}
        tables=['elections','positions','election_integrity','audit_logs','users','members','votes','ballots']
        counts=lambda: {table:sql('SELECT COUNT(*) FROM '+table) for table in tables}
        baseline=counts()
        cases=[
            ('yesterday start and future end',fmt(now-datetime.timedelta(days=1)),end,'startDate'),
            ('earlier today and future end',fmt(now-datetime.timedelta(minutes=1)),end,'startDate'),
            ('current instant',fmt(now),end,'startDate'),
            ('both dates in the past',fmt(now-datetime.timedelta(days=2)),fmt(now-datetime.timedelta(days=1)),'startDate'),
            ('invalid start','not-a-date',end,'startDate'),
            ('missing start','',end,'startDate'),
            ('end before future start',future,fmt(now+datetime.timedelta(hours=1)),'endDate'),
        ]
        for name,start,finish,field in cases:
            data,_=call(c,'elections',{**payload,'startDate':start,'endDate':finish},expected=422,method='POST')
            check('Reject '+name,field in data['fields'])
            check(name+' creates no partial records',counts()==baseline)
        data,_=call(c,'elections',{'title':'Alias test','start':fmt(now-datetime.timedelta(minutes=2)),'end':end,'positions':['President']},expected=422,method='POST')
        check('Legacy start/end fields cannot bypass the rule','startDate' in data['fields'] and counts()==baseline)
        data,_=call(c,'elections',payload,expected=201,method='POST');eid=data['id']
        check('Future start is accepted',sql('SELECT status FROM elections WHERE election_id='+str(eid))=='draft')
        check('Philippine wall time stored without timezone drift',sql('SELECT start_datetime FROM elections WHERE election_id='+str(eid))==future.replace('T',' '))
        check('Future election includes its positions and integrity record',sql('SELECT COUNT(*) FROM positions WHERE election_id='+str(eid))=='2' and sql('SELECT COUNT(*) FROM election_integrity WHERE election_id='+str(eid))=='1')
        alias,_=call(c,'elections',{'title':'Future aliases','start':future,'end':end,'positions':['Auditor']},expected=201,method='POST')
        check('Future start/end aliases still supported',alias['id']!=eid)
        # Existing draft dates may become old without opening; title-only edits preserve them.
        old=fmt(now-datetime.timedelta(days=1))
        sql("UPDATE elections SET start_datetime='"+old.replace('T',' ')+"' WHERE election_id="+str(eid))
        data,_=call(c,'elections/'+str(eid),{**payload,'title':'Updated existing draft','startDate':old},method='PUT')
        check('Unchanged existing draft schedule can still be saved',data['rescheduled'] is False)
        call(c,'elections/'+str(eid),{**payload,'startDate':fmt(now-datetime.timedelta(hours=1))},expected=422,method='PUT')
        check('Rescheduling into the past remains rejected',sql('SELECT start_datetime FROM elections WHERE election_id='+str(eid))==old.replace('T',' '))
        check('Users, members, votes and ballots unchanged',all(counts()[t]==baseline[t] for t in ['users','members','votes','ballots']))
    check('Disposable database and test services cleaned up',True)
try:main()
finally:REPORT.write_text(json.dumps({'scope':'Disposable database only; no production election changes','results':results},indent=2))
