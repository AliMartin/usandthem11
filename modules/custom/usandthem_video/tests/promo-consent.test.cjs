// Run with: node modules/custom/usandthem_video/tests/promo-consent.test.cjs
// Exercise the actual behavior with fake player/consent APIs; no external calls.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

let created = 0;
let destroyed = 0;
const listeners = {};
const mount = { hidden: true, children: [], replaceChildren(...children) { this.children = children; } };
const notice = { hidden: false };
const wrapper = {
  dataset: { provider: 'youtube', videoId: 'abcdefghijk', title: 'Promo' },
  querySelector(selector) { return selector === '[data-promo-consent]' ? notice : mount; },
};
const watchers = new Set();
const manager = {
  confirmed: false, savedConsents: {}, consents: {},
  watch(watcher) { watchers.add(watcher); },
  unwatch(watcher) { watchers.delete(watcher); },
};
const Drupal = { url: (path) => '/' + path, behaviors: { klaro: { manager } } };
const once = () => [wrapper];
once.remove = () => [wrapper];
class Plyr {
  constructor(element) { created++; this.element = element; }
  destroy(callback) { destroyed++; callback?.(); }
}
const document = {
  createElement() { return { dataset: {}, setAttribute() {} }; },
  getElementById() { return null; },
};
const window = { addEventListener(name, callback) { listeners[name] = callback; }, setTimeout };
vm.runInNewContext(fs.readFileSync('modules/custom/usandthem_video/js/promo-video.js', 'utf8'), { Drupal, once, Plyr, document, window });
Drupal.behaviors.usandthemPromoVideo.attach({});
assert.equal(created, 0, 'No YouTube player before saved consent');
manager.consents.youtube = true;
for (const watcher of watchers) watcher.update();
assert.equal(created, 0, 'Unsaved preference does not load YouTube');
manager.confirmed = true;
manager.savedConsents.youtube = true;
for (const watcher of watchers) watcher.update();
assert.equal(created, 1);
assert.equal(notice.hidden, true);
assert.equal(mount.hidden, false);
for (const watcher of watchers) watcher.update();
assert.equal(created, 1, 'Repeated notifications do not duplicate the player');
manager.savedConsents.youtube = false;
for (const watcher of watchers) watcher.update();
assert.equal(destroyed, 1, 'Revoking saved consent removes the external player');
assert.equal(mount.children.length, 0);
assert.equal(notice.hidden, false);
assert.equal(mount.hidden, true);
Drupal.behaviors.usandthemPromoVideo.detach({}, {}, 'unload');
assert.equal(watchers.size, 0, 'AJAX unload releases the consent watcher');
console.log('Passed: YouTube consent gating, revocation, duplicate prevention and cleanup.');
