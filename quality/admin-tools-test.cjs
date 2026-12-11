'use strict';
const fs = require('node:fs');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const path = require('node:path');
const theme = fs.readFileSync(path.join(__dirname, '../eclipse/js/theme.js'), 'utf8');
const admin = fs.readFileSync(path.join(__dirname, '../eclipse/js/admin.js'), 'utf8');
for (const name of ['setupAdminLists','setupAdminDashboard','setupAdminCommandPalette','commandIcon']) {
    assert.ok(!theme.includes('function '+name+'('), name+' leaked into common JS');
    assert.ok(admin.includes('function '+name+'('), name+' missing from admin JS');
}
const start = admin.lastIndexOf('    function setupAdminTools()');
const end = admin.lastIndexOf('}());');
assert.ok(start >= 0 && end > start);
for (const modern of [true,false]) for (const ready of [true,false]) {
    const calls = [];
    let listener;
    const document = {
        body: {classList:{contains: name => name === 'eclipse-admin-page' || (modern && name === 'admin-ui-mode-modern')}},
        documentElement:{getAttribute:()=>ready?'true':null},
        addEventListener:(name,fn,opts)=>{assert.equal(name,'eclipse:admin-ready');assert.equal(opts.once,true);listener=fn;}
    };
    vm.runInNewContext(admin.slice(start,end), {document,setupAdminDashboard:()=>calls.push('dashboard'),setupAdminCommandPalette:()=>calls.push('palette'),setupAdminLists:()=>calls.push('lists')});
    if (!ready) { assert.equal(calls.length,0); listener(); }
    assert.deepEqual(calls,modern?['dashboard','palette','lists']:[]);
}
assert.ok(theme.indexOf("document.dispatchEvent(new Event('eclipse:admin-ready'))") < theme.lastIndexOf('enhanceStoryEditor();'));
console.log('Conditional administration JavaScript checks passed');
