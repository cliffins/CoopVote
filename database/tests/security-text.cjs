// Execute the actual rendering functions; reject interpretation of untrusted text as markup.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const root = path.join(__dirname, '../..');
const html = fs.readFileSync(process.env.SECURITY_PAGE || path.join(root, 'admin/security-logs.php'), 'utf8');
const script = [...html.matchAll(/<script>([\s\S]*?)<\/script>/g)].map(m => m[1]).find(s => s.includes('function renderLogList'));
const app = fs.readFileSync(path.join(root, 'assets/js/app.js'), 'utf8');
const escapeFunction = app.match(/  function escapeHtml\(s\) \{[\s\S]*?\n  \}/)[0] + '\n' + app.match(/  function esc\(s\) \{[\s\S]*?\n  \}/)[0];
const elements = new Map();
function node(tag = 'div') {
  return {tag, textContent: '', innerHTML: '', children: [], classList: {add() {}},
    appendChild(child) { this.children.push(child); }, append(...children) {this.children.push(...children);}};
}
function get(id) { if (!elements.has(id)) elements.set(id, node()); return elements.get(id); }
const context = vm.createContext({document: {getElementById: get, createElement: node}, window: {addEventListener() {}}, CoopVote: {presentToast() {}}});
vm.runInContext(escapeFunction + '\n' + script, context);
const run = code => vm.runInContext(code, context);
const payloads = ['<img src=x onerror="globalThis.attack=1">', '<script>globalThis.attack=1</script>', '"><svg onload=alert(1)>', '& < > " \' Unicode ñ'];
let count = 0;
for (const payload of payloads) {
  context.payload = payload;
  run("showToast(payload, 'error')");
  const toast = get('toast-wrap').children.at(-1);
  assert.equal(toast.children.find(n => n.tag === 'span')?.textContent, payload, 'Toast must insert message as text'); count++;
  assert.ok(!toast.innerHTML.includes(payload), 'Untrusted toast content must not be interpolated into HTML'); count++;
  run("secData={logPagination:{page:1,perPage:50,total:1}};currentLogs=[{event:payload,actor:payload,ip:payload,role:payload,userAgent:payload,type:'auth',time:'2026-11-20 14:00',flagged:false}];renderLogList();showLogDetail(0)");
  assert.ok(get('log-list').innerHTML.includes(run('esc(payload)'))); count++;
  assert.ok(get('log-detail-body').innerHTML.includes(run('esc(payload)'))); count++;
  assert.doesNotMatch(get('log-list').innerHTML, /<script>|<img src=x|<svg onload=/); count++;
  assert.doesNotMatch(get('log-detail-body').innerHTML, /<script>|<img src=x|<svg onload=/); count++;
}
console.log(`${count} security message/log escaping checks PASS (actual inline functions; minimal DOM adapter, not a browser penetration test).`);
