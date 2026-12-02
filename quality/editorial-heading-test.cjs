'use strict';
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const root = path.resolve(__dirname, '..', 'eclipse', 'css');
const common = fs.readFileSync(path.join(root, 'components.css'), 'utf8');
const plugins = fs.readFileSync(path.join(root, 'plugins.css'), 'utf8');
const scope = 'body.theme-eclipse:not(.eclipse-admin-page) :is(.story_introtext,.story_bodytext,.eclipse-staticpage-content) ';
const exclusion = ':not(.block-title,.story_title)';
for (const level of [2, 3, 4, 5, 6]) {
    const selector = scope + 'h' + level + exclusion;
    assert(common.includes(selector + '{'), 'Missing shared editorial H' + level);
}
const h2 = common.split(scope + 'h2' + exclusion + '{')[1].split('}')[0];
assert(h2.includes('border-inline-start:4px solid var(--eclipse-primary)'), 'Missing H2 accent');
assert(h2.includes('var(--eclipse-surface)'), 'H2 background must follow the palette');
assert(!/\\.eclipse-staticpage-content\\s+h[2-6]\\s*\\{/.test(plugins), 'Static Pages must not override the shared hierarchy');
console.log('Eclipse shared editorial heading regression passed');
