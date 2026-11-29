#!/usr/bin/env python3
"""Voter profile field checks on a disposable socket-only database."""
import contextlib, http.cookiejar, importlib.util, json, os, secrets, socket, subprocess, tempfile, time, urllib.error, urllib.request
from pathlib import Path
ROOT=Path(__file__).resolve().parents[2]
REPORT=Path(os.environ.get('COOPVOTE_LOGIN_BRANDING_REPORT','/tmp/coopvote-login-branding-results.json'))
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
        logo='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='
        output=Path('/tmp/coopvote-login-branding');output.mkdir(exist_ok=True)
        def brand(data):
            value=json.dumps(data).encode().hex()
            sql("INSERT INTO settings(setting_key,setting_value) VALUES ('site_branding',CONVERT(0x"+value+" USING utf8mb4)) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)")
        def login():return urllib.request.urlopen(f'http://127.0.0.1:{port}/login.php').read().decode()
        brand({'text':'Demo <Coop>','logo':logo})
        html=login();(output/'custom.html').write_text(html)
        check('Custom logo is embedded in initial HTML', 'src="'+logo+'"' in html)
        check('Brand name is HTML escaped','Demo &lt;Coop&gt;' in html)
        check('Original default icon kept only as inert fallback', '<template data-brand-fallback>' in html)
        check('Refresh keeps server-rendered custom logo','src="'+logo+'"' in login())
        brand({'text':'CoopVote','logo':None})
        html=login();(output/'default.html').write_text(html)
        check('No custom logo uses default markup','<template data-brand-fallback>' not in html and '<div class="brand-name">Coop<span>Vote</span></div>' in html)
        brand({'text':'Demo','logo':'javascript:alert(1)'})
        html=login()
        check('Unsafe image scheme cannot enter HTML','javascript:alert' not in html)
        sql("DELETE FROM settings WHERE setting_key='site_branding'")
        check('Absent settings keep login available','id="login-form"' in login())
        subprocess.run(['node',str(ROOT/'database/tests/login-branding-ui.cjs'),'/tmp/coopvote-validation-browser/node_modules/playwright',str(output)],check=True)
        check('Browser first paint and async logo reset checks',True)
    check('Disposable database and test services cleaned up',True)
try:main()
finally:REPORT.write_text(json.dumps({'scope':'Disposable database; synthetic branding only','results':results},indent=2))
