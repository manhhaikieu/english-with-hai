export function createMemoryStore() {
  const values = new Map();
  const sortedSets = new Map();
  const expires = new Map();

  function purge(key) {
    const deadline = expires.get(key);
    if (deadline && deadline <= Date.now()) {
      values.delete(key);
      sortedSets.delete(key);
      expires.delete(key);
    }
  }

  const store = {
    on() {},
    async connect() {},
    async ping() { return 'PONG'; },
    async get(key) { purge(key); return values.has(key) ? values.get(key) : null; },
    async set(key, value, options = {}) {
      values.set(key, String(value));
      if (options.EX) expires.set(key, Date.now() + Number(options.EX) * 1000);
      return 'OK';
    },
    async del(...input) {
      const keys = input.flat();
      let deleted = 0;
      for (const key of keys) {
        deleted += values.delete(key) || sortedSets.delete(key) ? 1 : 0;
        expires.delete(key);
      }
      return deleted;
    },
    async exists(key) { purge(key); return values.has(key) || sortedSets.has(key) ? 1 : 0; },
    async zAdd(key, entry) {
      purge(key);
      const set = sortedSets.get(key) || new Map();
      set.set(String(entry.value), Number(entry.score));
      sortedSets.set(key, set);
      return 1;
    },
    async zRangeWithScores(key, start, stop) {
      purge(key);
      const rows = Array.from((sortedSets.get(key) || new Map()).entries())
        .map(([value, score]) => ({value, score})).sort((a, b) => a.score - b.score);
      const end = stop < 0 ? rows.length : stop + 1;
      return rows.slice(start, end);
    },
    async zRem(key, members) {
      purge(key);
      const set = sortedSets.get(key);
      if (!set) return 0;
      let removed = 0;
      for (const member of (Array.isArray(members) ? members : [members])) removed += set.delete(String(member)) ? 1 : 0;
      return removed;
    },
    multi() {
      const operations = [];
      const transaction = {};
      for (const method of ['set', 'del', 'zAdd', 'zRem']) {
        transaction[method] = (...args) => { operations.push(() => store[method](...args)); return transaction; };
      }
      transaction.exec = () => Promise.all(operations.map((operation) => operation()));
      return transaction;
    }
  };
  return store;
}
