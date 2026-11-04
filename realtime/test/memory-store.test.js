import test from 'node:test';
import assert from 'node:assert/strict';
import {createMemoryStore} from '../src/memory-store.js';

test('memory store supports the matchmaking Redis subset', async () => {
  const store = createMemoryStore();
  await store.set('player:1', 'ready', {EX: 10});
  assert.equal(await store.get('player:1'), 'ready');
  await store.zAdd('queue:A1', {score: 20, value: '2'});
  await store.zAdd('queue:A1', {score: 10, value: '1'});
  assert.deepEqual(await store.zRangeWithScores('queue:A1', 0, -1), [{value:'1',score:10},{value:'2',score:20}]);
  await store.multi().zRem('queue:A1', ['1']).del('player:1').exec();
  assert.equal(await store.get('player:1'), null);
});
