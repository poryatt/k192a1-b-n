const CANDIDATES = {
  cur: `radial-gradient(22% 25% at 78% 30%, rgba(20, 184, 166, 0.34), transparent),
        radial-gradient(25% 27% at 25% 32%, rgba(45, 212, 191, 0.24), transparent),
        radial-gradient(45% 29% at 50% 34%, rgba(13, 111, 120, 0.12), transparent)`,
  wide1: `radial-gradient(50% 45% at 78% 28%, rgba(20, 184, 166, 0.34), transparent),
          radial-gradient(48% 42% at 24% 30%, rgba(45, 212, 191, 0.24), transparent),
          radial-gradient(60% 46% at 48% 24%, rgba(13, 111, 120, 0.12), transparent)`,
  wide2: `radial-gradient(65% 55% at 82% 30%, rgba(20, 184, 166, 0.34), transparent),
          radial-gradient(60% 52% at 18% 34%, rgba(45, 212, 191, 0.24), transparent),
          radial-gradient(75% 58% at 46% 28%, rgba(13, 111, 120, 0.12), transparent)`,
  wide3: `radial-gradient(45% 42% at 68% 26%, rgba(20, 184, 166, 0.34), transparent),
          radial-gradient(44% 40% at 30% 28%, rgba(45, 212, 191, 0.24), transparent),
          radial-gradient(58% 46% at 50% 20%, rgba(13, 111, 120, 0.12), transparent)`,
  wide4: `radial-gradient(55% 50% at 74% 24%, rgba(20, 184, 166, 0.34), transparent),
          radial-gradient(52% 48% at 24% 26%, rgba(45, 212, 191, 0.24), transparent),
          radial-gradient(66% 52% at 48% 18%, rgba(13, 111, 120, 0.12), transparent)`,
  plat1: `radial-gradient(50% 45% at 72% 26%, rgba(20, 184, 166, 0.34) 0%, rgba(20, 184, 166, 0.34) 30%, transparent 100%),
          radial-gradient(48% 42% at 26% 28%, rgba(45, 212, 191, 0.24) 0%, rgba(45, 212, 191, 0.24) 30%, transparent 100%),
          radial-gradient(62% 46% at 50% 22%, rgba(13, 111, 120, 0.12) 0%, rgba(13, 111, 120, 0.12) 30%, transparent 100%)`,
  big: `radial-gradient(85% 75% at 70% 22%, rgba(20, 184, 166, 0.34), transparent),
        radial-gradient(80% 70% at 25% 26%, rgba(45, 212, 191, 0.24), transparent),
        radial-gradient(90% 75% at 48% 18%, rgba(13, 111, 120, 0.12), transparent)`,
  stack: `radial-gradient(40% 40% at 50% 34%, rgba(20, 184, 166, 0.34), transparent),
          radial-gradient(42% 42% at 50% 30%, rgba(45, 212, 191, 0.24), transparent),
          radial-gradient(44% 44% at 50% 26%, rgba(13, 111, 120, 0.12), transparent)`,
};

async function main() {
  const opts = parseArgs(['--base=http://127.0.0.1:8080', '--login=owner@kabin.test', '--password=Demo!1405']);
  acquireLock();
  let session = null;
  try {
    session = await launchSession(opts);
    session.base = opts.base;
    await login(session, opts);
    await goto(session, '/dashboard', 2300);
    await bringToFront(session.client);
    await ensurePageVisible(session, 'glow', { throwOnHidden: true });
    await evaluate(session.client, 'window.scrollTo(0, 0)');
    await quiescePointerForCapture(session);
    await delay(200);
    const regions = await findGlowRegions(session);
    const list = await evaluate(session.client, `(() => {
      const all = document.getAnimations();
      window.__qaDiagAnims = all;
      all.forEach(a => { try { a.pause(); } catch (e) {} });
      window.__qaDiagT0 = all.map(a => Math.round(Number(a.currentTime) || 0));
      return all.map((a, i) => ({ i, name: String(a.animationName || ''), base: window.__qaDiagT0[i] }));
    })()`);
    const auraIdx = list.find((a) => a.name === 'kabin-dashboard-aura').i;
    async function frame(offsets, extraCss) {
      await evaluate(session.client, `(async () => {
        let st = document.getElementById('qa-var');
        if (!st) { st = document.createElement('style'); st.id = 'qa-var'; document.head.appendChild(st); }
        st.textContent = ${JSON.stringify(extraCss)};
        (window.__qaDiagAnims || []).forEach((a, i) => {
          const off = ${JSON.stringify(offsets)}[i] ?? 0;
          try { a.currentTime = window.__qaDiagT0[i] + off; } catch (e) {}
        });
        await new Promise(r => requestAnimationFrame(() => requestAnimationFrame(() => r(true))));
        return true;
      })()`);
      const png = await screenshotPng(session);
      return decodePng(png);
    }
    const phases = [0, 4500];
    for (const [name, bg] of Object.entries(CANDIDATES)) {
      console.log('testing', name, 'at', new Date().toISOString());
      const css = `.dashboard-grid::before { inset: -24px -20px -16px !important; background: ${bg} !important; }`;
      const vals = [];
      for (const ph of phases) {
        const offA = new Array(list.length).fill(0);
        offA[auraIdx] = ph;
        const A = await frame(offA, css);
        const offB = offA.slice();
        offB[auraIdx] = ph + 10000;
        const B = await frame(offB, css);
        const d = diffImages(B, A, regions.grid);
        vals.push({ ph, mean: d.mean, max: d.max });
      }
      const maxMean = Math.max(...vals.map((v) => v.mean));
      const minMean = Math.min(...vals.map((v) => v.mean));
      console.log(name.padEnd(7), 'min', minMean.toFixed(3), 'max', maxMean.toFixed(3), vals.map((v) => `${v.ph / 1000}s:${v.mean}/m${v.max}`).join(' '));
    }
  } catch (e) {
    console.error(e);
  } finally {
    if (session) await closeSession(session);
    releaseLock(true);
  }
}
main();
