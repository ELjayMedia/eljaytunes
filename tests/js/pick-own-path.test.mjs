import assert from 'node:assert/strict';
import test from 'node:test';
import {pickOwnPath} from '../../common/foundation/resources/client/ui/library/utils/objects/pick-own-path.ts';

test('reads nested menu settings, ad slots and sort fields', () => {
  assert.equal(pickOwnPath('billing.enabled', {billing: {enabled: false}}), false);
  assert.equal(pickOwnPath('ads.artist_top', {ads: {artist_top: 'markup'}}), 'markup');
  assert.equal(pickOwnPath('artist.name', {artist: {name: 'A'}}), 'A');
});

test('supports dotted and bracket array indices, including the final item', () => {
  const data = {artists: [{name: 'A'}, {name: 'B'}]};
  assert.equal(pickOwnPath('artists.0.name', data), 'A');
  assert.equal(pickOwnPath('artists[0].name', data), 'A');
  assert.equal(pickOwnPath('artists[-1].name', data), 'B');
});

test('returns no value for absent, inherited or non-object entries', () => {
  assert.equal(pickOwnPath('artist.name', {artist: null}), undefined);
  assert.equal(pickOwnPath('artist.name', {artist: 'A'}), undefined);
  assert.equal(pickOwnPath('artist.name', Object.create({artist: {name: 'A'}})), undefined);
  assert.equal(pickOwnPath('artist.name', {artist: {}}), undefined);
});
