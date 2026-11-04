import test from 'node:test';
import assert from 'node:assert/strict';
import {hintForWord, normalizeGuess, pronunciationForRound, publicRound, ratingWindow, scoreAnswer} from '../src/game.js';
test('typed answers score one round only', () => { assert.equal(scoreAnswer(true), 1); assert.equal(scoreAnswer(false), 0); });
test('normalization is case insensitive and collapses spaces', () => { assert.equal(normalizeGuess('  Reliable  '), 'reliable'); assert.equal(normalizeGuess('ice   cream'), 'ice cream'); });
test('public round never exposes the answer', () => {
  const output = publicRound('m1', {roundNumber:1,word:'reliable',definition:'đáng tin cậy',maskedExample:'a ******** friend',exampleTranslation:'',wordLength:8}, 10);
  assert.equal(output.word, undefined); assert.equal(output.wordLength, 8); assert.deepEqual(hintForWord('reliable', 2), [{position:0,letter:'r'},{position:2,letter:'l'}]);
});
test('pronunciation prefers recorded audio and falls back to English speech', () => {
  assert.deepEqual(pronunciationForRound({word:'reliable',audio:'https://cdn.test/reliable.mp3'}), {type:'audio',src:'https://cdn.test/reliable.mp3'});
  assert.deepEqual(pronunciationForRound({word:'reliable',audio:'speech:en-GB'}), {type:'speech',text:'reliable',lang:'en-GB'});
});
test('ratingWindow expands and caps', () => { assert.equal(ratingWindow(0),100); assert.equal(ratingWindow(10000),200); assert.equal(ratingWindow(90000),400); });
