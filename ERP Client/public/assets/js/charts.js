/* ============================================================================
   LedgerCore ERP — Zero-Dependency Retina Canvas Chart Engine
   Supports: Bar, Grouped Bar, Line / Area, and Doughnut Charts (100% offline!)
   ============================================================================ */
window.ErpCharts = (function () {
  function setupCanvas(canvas) {
    const dpr = window.devicePixelRatio || 1;
    const rect = canvas.parentElement.getBoundingClientRect();
    const w = Math.max(260, rect.width || 400);
    const h = Math.max(200, rect.height || 260);
    canvas.width = w * dpr;
    canvas.height = h * dpr;
    canvas.style.width = w + 'px';
    canvas.style.height = h + 'px';
    const ctx = canvas.getContext('2d');
    ctx.scale(dpr, dpr);
    ctx.clearRect(0, 0, w, h);
    return { ctx, w, h };
  }

  function shortNum(v) {
    const a = Math.abs(v);
    if (a >= 1000000) return (v / 1000000).toFixed(1) + 'M';
    if (a >= 1000) return (v / 1000).toFixed(0) + 'k';
    return String(Math.round(v));
  }

  function drawGrid(ctx, padL, padT, plotW, plotH, minV, maxV) {
    ctx.strokeStyle = '#e2e8f0';
    ctx.fillStyle = '#64748b';
    ctx.font = '11px -apple-system, Segoe UI, sans-serif';
    ctx.textAlign = 'right';
    ctx.textBaseline = 'middle';
    const steps = 4;
    for (let i = 0; i <= steps; i++) {
      const y = padT + (plotH * i) / steps;
      const val = maxV - ((maxV - minV) * i) / steps;
      ctx.beginPath();
      ctx.moveTo(padL, y);
      ctx.lineTo(padL + plotW, y);
      ctx.stroke();
      ctx.fillText(shortNum(val), padL - 8, y);
    }
  }

  function barChart(id, labels, datasets) {
    const canvas = document.getElementById(id);
    if (!canvas) return;
    const { ctx, w, h } = setupCanvas(canvas);
    const padL = 48, padR = 16, padT = 26, padB = 34;
    const plotW = w - padL - padR, plotH = h - padT - padB;
    const maxV = Math.max(100, ...datasets.flatMap(d => d.data)) * 1.15;

    // Legend
    let lx = padL;
    ctx.font = '600 11px -apple-system, Segoe UI, sans-serif';
    ctx.textAlign = 'left';
    datasets.forEach(d => {
      ctx.fillStyle = d.color;
      ctx.fillRect(lx, 6, 10, 10);
      ctx.fillStyle = '#334155';
      ctx.fillText(d.label, lx + 14, 11);
      lx += ctx.measureText(d.label).width + 32;
    });

    drawGrid(ctx, padL, padT, plotW, plotH, 0, maxV);
    const groupW = plotW / Math.max(1, labels.length);
    const barW = Math.min(28, (groupW * 0.68) / datasets.length);

    labels.forEach((lbl, i) => {
      const gx = padL + i * groupW + (groupW - barW * datasets.length - (datasets.length - 1) * 4) / 2;
      datasets.forEach((d, di) => {
        const val = Math.max(0, d.data[i] || 0);
        const bh = (val / maxV) * plotH;
        const bx = gx + di * (barW + 4);
        const by = padT + plotH - bh;
        ctx.fillStyle = d.color;
        ctx.beginPath();
        const r = Math.min(4, bh / 2);
        ctx.roundRect ? ctx.roundRect(bx, by, barW, bh, [r, r, 0, 0]) : ctx.rect(bx, by, barW, bh);
        ctx.fill();
      });
      ctx.fillStyle = '#64748b';
      ctx.font = '11px -apple-system, Segoe UI, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'top';
      ctx.fillText(lbl, padL + i * groupW + groupW / 2, padT + plotH + 10);
    });
  }

  function lineChart(id, labels, datasets) {
    const canvas = document.getElementById(id);
    if (!canvas) return;
    const { ctx, w, h } = setupCanvas(canvas);
    const padL = 48, padR = 16, padT = 26, padB = 34;
    const plotW = w - padL - padR, plotH = h - padT - padB;
    const allVals = datasets.flatMap(d => d.data);
    const minV = Math.min(0, ...allVals);
    const maxV = Math.max(100, ...allVals) * 1.15;
    const range = Math.max(1, maxV - minV);

    let lx = padL;
    ctx.font = '600 11px -apple-system, Segoe UI, sans-serif';
    ctx.textAlign = 'left';
    datasets.forEach(d => {
      ctx.fillStyle = d.color;
      ctx.fillRect(lx, 6, 10, 10);
      ctx.fillStyle = '#334155';
      ctx.fillText(d.label, lx + 14, 11);
      lx += ctx.measureText(d.label).width + 32;
    });

    drawGrid(ctx, padL, padT, plotW, plotH, minV, maxV);
    const stepX = labels.length > 1 ? plotW / (labels.length - 1) : plotW;

    datasets.forEach(d => {
      const pts = labels.map((_, i) => ({
        x: padL + i * stepX,
        y: padT + plotH - (((d.data[i] || 0) - minV) / range) * plotH,
      }));
      // Subtle area fill
      ctx.beginPath();
      pts.forEach((p, i) => i === 0 ? ctx.moveTo(p.x, p.y) : ctx.lineTo(p.x, p.y));
      ctx.lineTo(pts[pts.length - 1].x, padT + plotH);
      ctx.lineTo(pts[0].x, padT + plotH);
      ctx.closePath();
      ctx.fillStyle = d.fill || 'rgba(37,99,235,0.08)';
      ctx.fill();

      // Line stroke
      ctx.beginPath();
      pts.forEach((p, i) => i === 0 ? ctx.moveTo(p.x, p.y) : ctx.lineTo(p.x, p.y));
      ctx.strokeStyle = d.color;
      ctx.lineWidth = 2.4;
      ctx.stroke();

      // Dots
      pts.forEach(p => {
        ctx.beginPath();
        ctx.arc(p.x, p.y, 3.8, 0, Math.PI * 2);
        ctx.fillStyle = '#fff';
        ctx.fill();
        ctx.strokeStyle = d.color;
        ctx.lineWidth = 2;
        ctx.stroke();
      });
    });

    ctx.fillStyle = '#64748b';
    ctx.font = '11px -apple-system, Segoe UI, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'top';
    labels.forEach((lbl, i) => {
      ctx.fillText(lbl, padL + i * stepX, padT + plotH + 10);
    });
  }

  function doughnutChart(id, items) {
    const canvas = document.getElementById(id);
    if (!canvas) return;
    const { ctx, w, h } = setupCanvas(canvas);
    const total = items.reduce((s, it) => s + Math.max(0, it.value), 0);
    const cx = Math.min(w * 0.34, 130);
    const cy = h / 2;
    const r = Math.min(cx - 18, h / 2 - 22, 82);

    if (total <= 0) {
      ctx.fillStyle = '#94a3b8';
      ctx.font = '13px -apple-system, Segoe UI, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText('No data yet', w / 2, h / 2);
      return;
    }

    let start = -Math.PI / 2;
    items.forEach(it => {
      if (it.value <= 0) return;
      const slice = (it.value / total) * Math.PI * 2;
      ctx.beginPath();
      ctx.arc(cx, cy, r, start, start + slice);
      ctx.arc(cx, cy, r * 0.56, start + slice, start, true);
      ctx.closePath();
      ctx.fillStyle = it.color;
      ctx.fill();
      start += slice;
    });

    ctx.fillStyle = '#0f172a';
    ctx.font = '700 16px -apple-system, Segoe UI, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(String(total), cx, cy - 6);
    ctx.fillStyle = '#64748b';
    ctx.font = '10px -apple-system, Segoe UI, sans-serif';
    ctx.fillText('INVOICES', cx, cy + 10);

    // Legend on right
    let ly = Math.max(24, cy - (items.length * 24) / 2);
    const lx = cx + r + 28;
    ctx.textAlign = 'left';
    items.forEach(it => {
      ctx.fillStyle = it.color;
      ctx.beginPath();
      ctx.roundRect ? ctx.roundRect(lx, ly - 5, 11, 11, 3) : ctx.rect(lx, ly - 5, 11, 11);
      ctx.fill();
      ctx.fillStyle = '#334155';
      ctx.font = '600 12px -apple-system, Segoe UI, sans-serif';
      ctx.fillText(`${it.label} (${it.value})`, lx + 18, ly);
      ly += 24;
    });
  }

  return { barChart, lineChart, doughnutChart };
})();
