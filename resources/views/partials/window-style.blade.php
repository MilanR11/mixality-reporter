@once
<style>
@@font-face{font-family:mxrJ;font-weight:700;font-display:swap;src:url({{ route('mixality-reporter.file', ['name' => 'pismo-700.woff2']) }}) format('woff2');unicode-range:U+0000-00FF,U+2000-206F,U+20AC}
@@font-face{font-family:mxrJ;font-weight:700;font-display:swap;src:url({{ route('mixality-reporter.file', ['name' => 'pismo-ext-700.woff2']) }}) format('woff2');unicode-range:U+0100-02BA,U+1E00-1E9F}
@@font-face{font-family:mxrJ;font-weight:800;font-display:swap;src:url({{ route('mixality-reporter.file', ['name' => 'pismo-800.woff2']) }}) format('woff2');unicode-range:U+0000-00FF,U+2000-206F,U+20AC}
@@font-face{font-family:mxrJ;font-weight:800;font-display:swap;src:url({{ route('mixality-reporter.file', ['name' => 'pismo-ext-800.woff2']) }}) format('woff2');unicode-range:U+0100-02BA,U+1E00-1E9F}
.mxr-win{--bg:#f3f7fd;--s:#fff;--ln:#dce6f7;--k:#0b203d;--k2:#3d4f6b;--k3:#5a6b85;--ti:#eaf1ff;--tt:#1846c9;--ok:#0b7a53;--okb:#e2f7ec;--w:#8a4b00;--wb:#fff3dc;--r:#c22a1c;--rb:#ffe6e3;box-sizing:border-box;padding:0;border:0;overflow:hidden;background:var(--bg);color:var(--k);font:400 15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;letter-spacing:normal;text-align:left;max-width:none;max-height:none;color-scheme:light}
@@media (prefers-color-scheme:dark){.mxr-win{--bg:#071530;--s:#0f2647;--ln:#22406e;--k:#e8f0ff;--k2:#b7c6de;--k3:#93a7c6;--ti:#16356b;--tt:#9fc2ff;--ok:#6ee0b0;--okb:#0f3b34;--w:#ffd28a;--wb:#3d2f14;--r:#ff9d92;--rb:#4a1f24;color-scheme:dark}}
.mxr-win[open]{display:grid;grid-template-columns:minmax(0,1fr)}
.mxr-win *{box-sizing:border-box;min-width:0}
.mxr-win h2,.mxr-win h3,.mxr-win p,.mxr-win ul,.mxr-win ol,.mxr-win li{margin:0;padding:0;list-style:none;font-size:inherit;font-weight:400;line-height:inherit;color:inherit}
.mxr-win h2,.mxr-win h3,.mxr-win .mxr-j{font-family:mxrJ,system-ui,sans-serif;font-weight:700;text-transform:none;letter-spacing:-.01em}
.mxr-win button,.mxr-win a{appearance:none;margin:0;padding:0;border:0;border-radius:0;background:none;box-shadow:none;font:inherit;color:inherit;text-align:left;text-decoration:none;text-transform:none;letter-spacing:inherit;cursor:pointer;width:auto;min-height:0}
.mxr-win [hidden]{display:none!important}
.mxr-win :focus-visible{outline:3px solid #60a5fa;outline-offset:2px}
.mxr-win h2:focus{outline:0}
.mxr-win svg{width:23px;height:23px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round;flex:none;display:block}
.mxr-win small{font-size:13.5px;color:var(--k3)}
.mxr-win img{display:block;max-width:100%}
.mxr-win .mxr-main{display:grid;grid-template-rows:auto minmax(0,1fr) auto auto;min-height:0;height:100%}
.mxr-win .mxr-top{padding:20px 18px;background:radial-gradient(70% 130% at 92% 0,#19a9ff,transparent),#1846c9;color:#fff;display:grid;grid-template-columns:auto 1fr auto;gap:12px;align-items:center}
.mxr-win .mxr-top img{width:52px;height:52px;border-radius:50%}
.mxr-win .mxr-top h2{font-weight:800;font-size:21px;line-height:1.2;overflow:hidden;text-overflow:ellipsis}
.mxr-win .mxr-top small,.mxr-win .mxr-side small{color:#dbe9ff;font-size:14px}
.mxr-win .mxr-top.mxr-sm{padding:14px 14px}
.mxr-win .mxr-top.mxr-sm h2{font-size:19px}
.mxr-win .mxr-x{width:44px;height:44px;border-radius:50%;background:#ffffff26;display:grid;place-items:center;color:#fff}
.mxr-win .mxr-gd{display:inline-block;width:9px;height:9px;border-radius:50%;background:#4ade80;margin-right:7px}
.mxr-win .mxr-gd.mxr-bad{background:#fca5a5}
.mxr-win .mxr-b{padding:16px;display:grid;grid-auto-rows:max-content;gap:12px;align-content:start;overflow:auto;overscroll-behavior:contain;min-height:0}
.mxr-win .mxr-nav{display:grid;grid-auto-flow:column;grid-auto-columns:1fr;background:var(--s);border-top:1px solid var(--ln);padding:8px 4px max(10px,env(safe-area-inset-bottom))}
.mxr-win .mxr-nav button{display:grid;justify-items:center;gap:3px;font-size:13px;color:var(--k3);position:relative;min-height:48px;align-content:center}
.mxr-win .mxr-nav .mxr-on{color:var(--tt);font-weight:600}
.mxr-win .mxr-nav i{position:absolute;left:55%;top:-2px;font-style:normal;background:#dc2626;color:#fff;border-radius:99px;font:600 12px/19px system-ui,sans-serif;min-width:19px;text-align:center;padding:0 4px}
.mxr-win .mxr-foot{display:flex;gap:10px;align-items:end;padding:12px 16px max(12px,env(safe-area-inset-bottom));background:var(--s);border-top:1px solid var(--ln)}
.mxr-win .mxr-foot:empty{display:none}
.mxr-win .mxr-foot>.mxr-bt{flex:1}
.mxr-win .mxr-c{background:var(--s);border:1px solid var(--ln);border-radius:19px;padding:14px 16px;box-shadow:0 5px 16px #14306b12;overflow:hidden;overflow-wrap:anywhere}
.mxr-win button.mxr-c,.mxr-win a.mxr-c{background:var(--s);border:1px solid var(--ln);border-radius:19px;padding:14px 16px;display:block;width:100%;box-shadow:0 5px 16px #14306b12}
.mxr-win button.mxr-c:hover,.mxr-win a.mxr-c:hover{border-color:#2563ff}
.mxr-win .mxr-c h3{font-size:16.5px;line-height:1.3}
.mxr-win .mxr-c h3.mxr-fin{display:flex;gap:9px;align-items:flex-start}
.mxr-win .mxr-mark{flex:none;display:grid;place-items:center;width:22px;height:22px;border-radius:50%;background:var(--ok);color:var(--s)}
.mxr-win .mxr-mark.mxr-no{background:var(--k3)}
.mxr-win .mxr-mark svg{width:62%;height:62%}
.mxr-win h3.mxr-gr{margin:8px 2px 0;font-size:15px;color:var(--k2)}
.mxr-win .mxr-c p,.mxr-win .mxr-p{color:var(--k2)}
.mxr-win .mxr-wait,.mxr-win button.mxr-wait{background:var(--wb);border-color:transparent}
.mxr-win .mxr-t{color:var(--w);font-weight:600;font-size:14px}
.mxr-win .mxr-big{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.mxr-win .mxr-big .mxr-c{display:grid;gap:9px;align-content:start;padding:15px}
.mxr-win .mxr-big small{line-height:1.35}
.mxr-win .mxr-c>.mxr-tag+h3{margin-top:9px}
.mxr-win .mxr-c>.mxr-bt,.mxr-win .mxr-c>p+.mxr-ask,.mxr-win .mxr-c>small+.mxr-ask{margin-top:11px}
.mxr-win .mxr-ic{width:46px;height:46px;border-radius:14px;display:grid;place-items:center;background:var(--ti);color:var(--tt)}
.mxr-win .mxr-ic.mxr-r{background:var(--rb);color:var(--r)}
.mxr-win .mxr-ic.mxr-g{background:var(--okb);color:var(--ok)}
.mxr-win .mxr-row{display:grid!important;grid-template-columns:46px 1fr auto;gap:13px;align-items:center}
.mxr-win .mxr-row.mxr-no{grid-template-columns:1fr auto;cursor:pointer}
.mxr-win .mxr-bt{min-height:48px;border-radius:14px;border:1px solid var(--ln);background:var(--s);font-weight:600;font-size:15.5px;line-height:1.2;color:var(--k);display:flex;gap:8px;align-items:center;justify-content:center;padding:8px 14px;text-align:center}
.mxr-win .mxr-bt:hover{border-color:#2563ff}
.mxr-win .mxr-bt.mxr-go{border:0;color:#fff;background:linear-gradient(135deg,#2563ff,#1e6ef7);box-shadow:0 8px 20px #2563ff45}
.mxr-win .mxr-bt.mxr-sq{width:50px;height:50px;flex:none;padding:0;border-radius:15px}
.mxr-win .mxr-bt.mxr-mn{min-height:42px;font-size:14.5px}
.mxr-win .mxr-bt[disabled]{opacity:.55;cursor:default}
.mxr-win .mxr-ln{font-weight:600;color:var(--tt);min-height:44px;display:inline-flex;align-items:center;gap:8px;justify-content:center}
.mxr-win .mxr-lb{font-weight:600;font-size:14.5px;margin-bottom:-5px;display:block}
.mxr-win .mxr-in{width:100%;background:var(--s);border:1px solid var(--ln);border-radius:15px;padding:13px 15px;min-height:50px;color:var(--k);font:inherit;font-size:16px;box-shadow:none;display:block;margin:0;height:auto}
.mxr-win textarea.mxr-in{resize:vertical;min-height:112px;line-height:1.45}
.mxr-win .mxr-foot textarea.mxr-in{resize:none;min-height:50px;max-height:140px;height:50px}
.mxr-win .mxr-in::placeholder{color:var(--k3);opacity:1}
.mxr-win .mxr-in:focus{outline:0;border-color:#2563ff;box-shadow:0 0 0 3px #2563ff33}
.mxr-win .mxr-ask{display:flex;gap:8px;margin-top:9px}
.mxr-win .mxr-stp{--step-size:30px;--step-color:var(--tt);display:flex;margin-top:11px}
.mxr-win .mxr-stp.mxr-ok{--step-color:var(--ok)}
.mxr-win .mxr-stp.mxr-compact{--step-size:22px}
.mxr-win .mxr-stp-step{display:flex;flex:1 1 0;flex-direction:column;align-items:center;gap:4px;position:relative;text-align:center}
.mxr-win .mxr-stp-step:not(:first-child)::before{content:"";position:absolute;top:calc(var(--step-size) / 2 - 1px);right:50%;width:100%;height:2px;background:var(--ln)}
.mxr-win .mxr-stp-step.mxr-on::before,.mxr-win .mxr-stp-step.mxr-current::before{background:var(--step-color)}
.mxr-win .mxr-stp-icon{position:relative;display:grid;place-items:center;width:var(--step-size);height:var(--step-size);border:1px solid var(--ln);border-radius:50%;background:var(--bg);color:var(--k3)}
.mxr-win .mxr-stp-icon svg{width:55%;height:55%}
.mxr-win .mxr-stp-step.mxr-on .mxr-stp-icon{background:var(--step-color);border-color:var(--step-color);color:var(--s)}
.mxr-win .mxr-stp-step.mxr-current .mxr-stp-icon{background:var(--s);border:2px solid var(--step-color);color:var(--step-color)}
.mxr-win .mxr-stp-step.mxr-current .mxr-stp-label{color:var(--k);font-weight:700}
.mxr-win .mxr-stp-label,.mxr-win .mxr-stp-time{font-size:12px;line-height:1.3;overflow-wrap:anywhere}
.mxr-win .mxr-tag{display:inline-block;font-weight:600;font-size:13px;line-height:1;padding:6px 10px;border-radius:99px;background:var(--ti);color:var(--tt)}
.mxr-win .mxr-tag.mxr-ok{background:var(--okb);color:var(--ok)}
.mxr-win .mxr-tag.mxr-w{background:var(--wb);color:var(--w)}
.mxr-win .mxr-tag.mxr-r{background:var(--rb);color:var(--r)}
.mxr-win .mxr-op{display:grid;gap:9px}
.mxr-win .mxr-op label{display:flex;gap:11px;align-items:center;cursor:pointer}
.mxr-win .mxr-op label:has(input:checked){border:2px solid #2563ff;background:var(--ti);font-weight:600}
.mxr-win input[type=radio]{appearance:auto;width:21px;height:21px;margin:0;flex:none;accent-color:#2563ff}
.mxr-win .mxr-sw{appearance:none;-webkit-appearance:none;width:50px;height:30px;margin:0;border:0;border-radius:99px;background:#9fb0c9;position:relative;cursor:pointer;flex:none}
.mxr-win .mxr-sw::after{content:"";position:absolute;left:3px;top:3px;width:24px;height:24px;border-radius:50%;background:#fff;transition:left .15s}
.mxr-win .mxr-sw:checked{background:#2563ff}
.mxr-win .mxr-sw:checked::after{left:23px}
.mxr-win .mxr-pl{display:grid;grid-template-columns:1fr 1fr;gap:9px}
.mxr-win .mxr-pl .mxr-bt{min-height:42px;font-size:14.5px}
.mxr-win .mxr-pl [aria-pressed=true]{border:2px solid #2563ff;background:var(--ti)}
.mxr-win .mxr-li{display:flex;justify-content:space-between;gap:12px;align-items:center}
.mxr-win .mxr-h{font-weight:800;font-size:24px;line-height:1.2;letter-spacing:-.02em}
.mxr-win .mxr-pr{font-weight:800;font-size:34px;line-height:1.3;white-space:nowrap}
.mxr-win .mxr-ms{max-width:84%;padding:11px 15px;border-radius:17px 17px 17px 5px;background:var(--s);border:1px solid var(--ln);overflow-wrap:anywhere;justify-self:start}
.mxr-win .mxr-ms p{white-space:pre-wrap;color:inherit}
.mxr-win .mxr-ms.mxr-me{justify-self:end;background:#2563ff;color:#fff;border:0;border-radius:17px 17px 5px 17px}
.mxr-win .mxr-ms.mxr-me small{color:#dbe6ff}
.mxr-win .mxr-ms img,.mxr-win .mxr-c .mxr-pic{margin-top:8px;max-height:220px;border-radius:11px;cursor:zoom-in}
.mxr-win .mxr-bub{display:grid;grid-template-columns:36px minmax(0,1fr);gap:9px;align-items:end;max-width:92%}
.mxr-win .mxr-bub>img{width:36px;height:36px;border-radius:50%}
.mxr-win .mxr-bub .mxr-ms{max-width:100%}
.mxr-win .mxr-av{width:36px;height:36px;border-radius:50%;display:grid;place-items:center;background:#0b203d;color:#fff;font-weight:700}
.mxr-win .mxr-ops{display:flex;gap:9px;padding-left:45px;flex-wrap:wrap}
.mxr-win .mxr-chips{display:grid;gap:9px}
.mxr-win .mxr-err{padding:11px 14px;border-radius:14px;background:var(--rb);color:var(--r);font-size:14.5px}
.mxr-win .mxr-note{padding:11px 14px;border-radius:14px;background:var(--wb);color:var(--w);font-size:14.5px}
.mxr-win .mxr-c.mxr-nw{padding:0}
.mxr-win .mxr-nw>img{width:100%;height:165px;object-fit:cover;object-position:left top}
.mxr-win .mxr-nw>div{padding:12px 16px 14px}
.mxr-win .mxr-done{justify-items:center;text-align:center;padding-top:26px}
.mxr-win .mxr-done>img{width:210px}
.mxr-win .mxr-done .mxr-c{width:100%;text-align:left;margin-top:8px}
.mxr-win .mxr-shot{position:relative}
.mxr-win .mxr-shot>img{width:100%;max-height:260px;object-fit:contain;border-radius:15px;border:1px solid var(--ln);background:#fff;cursor:pointer}
.mxr-win .mxr-two2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.mxr-win details.mxr-c>summary{cursor:pointer;font-weight:600;display:flex;justify-content:space-between;align-items:center;gap:10px;list-style:none;min-height:26px}
.mxr-win details>summary::-webkit-details-marker{display:none}
.mxr-win details[open]>summary{margin-bottom:11px}
.mxr-win .mxr-doc{white-space:pre-wrap;color:var(--k2)}
.mxr-win .mxr-ord{display:grid;grid-template-columns:auto 1fr auto auto;gap:9px;align-items:center}
.mxr-win .mxr-cl{display:grid;grid-auto-rows:max-content;gap:12px;align-content:start}
.mxr-win .mxr-side{display:none}
.mxr-win .mxr-mh{display:none}
.mxr-win .mxr-dots{display:inline-flex;gap:4px;align-items:center;color:var(--k3)}
.mxr-win .mxr-zoom{position:fixed;inset:0;z-index:10;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(0,0,0,.88);cursor:zoom-out}
.mxr-win .mxr-zoom img{max-height:100%;border-radius:6px;background:#fff}
.mxr-win{position:fixed;inset:0;width:100vw;width:100dvw;height:100vh;height:100dvh;margin:0;border-radius:0}
.mxr-win::backdrop{background:#0b203d80}
@@media (min-width:641px){.mxr-win{inset:auto 22px 22px auto;width:420px;height:min(700px,calc(100vh - 44px));border-radius:26px;box-shadow:0 30px 80px #0b203d80}.mxr-win[data-size=small]::backdrop{background:#0b203d26}}
@@media (min-width:900px){
.mxr-win[data-size=big]{inset:0;margin:auto;width:min(1080px,calc(100vw - 48px));height:min(730px,calc(100vh - 48px));grid-template-columns:200px minmax(0,1fr)}
.mxr-win[data-size=big] .mxr-side{background:radial-gradient(120% 40% at 20% 0,#19a9ff,transparent),#1846c9;color:#fff;padding:22px 14px;display:grid;gap:6px;align-content:start;overflow:auto}
.mxr-win .mxr-side img{width:58px;height:58px;border-radius:50%;margin:0 8px 6px}
.mxr-win .mxr-side b{font-weight:800;font-size:18px;line-height:1.25;margin:0 8px}
.mxr-win .mxr-side small{margin:0 8px 14px}
.mxr-win .mxr-side button{display:flex;gap:11px;align-items:center;padding:11px 12px;border-radius:13px;font-weight:600;min-height:46px}
.mxr-win .mxr-side button:hover{background:#ffffff1c}
.mxr-win .mxr-side .mxr-on{background:#ffffff2b}
.mxr-win .mxr-side button i{margin-left:auto;font-style:normal;background:#dc2626;border-radius:99px;font:600 12.5px/21px system-ui,sans-serif;min-width:21px;text-align:center;padding:0 5px}
.mxr-win[data-size=big] .mxr-top,.mxr-win[data-size=big] .mxr-nav{display:none}
.mxr-win[data-size=big] .mxr-mh{display:flex;align-items:center;gap:12px;padding:16px 22px 10px}
.mxr-win .mxr-mh h2{flex:1}
.mxr-win .mxr-mh h2:has(+small){flex:none}
.mxr-win .mxr-mh small{flex:1}
.mxr-win .mxr-mh .mxr-x{background:var(--s);border:1px solid var(--ln);color:var(--k)}
.mxr-win[data-size=big] .mxr-b{padding:4px 24px 22px}
.mxr-win[data-size=big] .mxr-foot{padding:12px 24px 16px}
.mxr-win[data-size=big] .mxr-foot>.mxr-bt.mxr-go:not(.mxr-sq){flex:0 1 220px;margin-left:auto}
.mxr-win[data-size=big] .mxr-two{display:grid;gap:20px;overflow:hidden;grid-template-rows:minmax(0,1fr);grid-auto-rows:auto;align-content:stretch}
.mxr-win .mxr-two>.mxr-cl{overflow:auto;padding:0 3px 6px 0;overscroll-behavior:contain}
.mxr-win[data-size=big] .mxr-two.mxr-f{grid-template-columns:1.55fr 1fr}
.mxr-win[data-size=big] .mxr-two.mxr-r{grid-template-columns:300px 1fr}
.mxr-win[data-size=big] .mxr-two.mxr-h2{grid-template-columns:1.7fr 1fr}
.mxr-win[data-size=big] .mxr-two.mxr-n{grid-template-columns:1fr 1fr;grid-template-rows:none;align-content:start;overflow:auto}
.mxr-win[data-size=big] .mxr-two.mxr-n .mxr-nw>img{height:230px}
.mxr-win .mxr-c.mxr-sel{border:2px solid #2563ff!important}
.mxr-win[data-size=big] .mxr-op{grid-template-columns:1fr 1fr}
.mxr-win .mxr-only-m{display:none!important}
}
@@media (max-width:899px){.mxr-win .mxr-only-pc{display:none!important}}
.mxr-fab{appearance:none;position:fixed;z-index:2147483000;box-sizing:border-box;--mt:calc(18px + env(safe-area-inset-top,0px));--mr:calc(18px + env(safe-area-inset-right,0px));--mb:calc(18px + env(safe-area-inset-bottom,0px));--ml:calc(18px + env(safe-area-inset-left,0px));--w:48px;--h:48px;width:var(--w);height:var(--h);right:var(--mr);top:calc(var(--mt) + (100% - var(--mt) - var(--mb) - var(--h)) * var(--mxr-p,1));margin:0;padding:0;border:0;border-radius:50%;background:#fff;display:grid;place-items:center;cursor:pointer;box-shadow:0 6px 18px #14306b66;color:#fff;font:800 26px/1 system-ui,sans-serif;overflow:visible;touch-action:none;user-select:none;-webkit-user-select:none;-webkit-touch-callout:none;transition:opacity .2s,visibility .2s,width .2s,height .2s}
.mxr-fab[data-edge=left]{right:auto;left:var(--ml)}
.mxr-fab[data-edge=top],.mxr-fab[data-edge=bottom]{right:auto;left:calc(var(--ml) + (100% - var(--ml) - var(--mr) - var(--w)) * var(--mxr-p,1))}
.mxr-fab[data-edge=top]{top:var(--mt)}
.mxr-fab[data-edge=bottom]{top:auto;bottom:var(--mb)}
.mxr-fab:hover{box-shadow:0 8px 24px #14306b99}
.mxr-fab:focus-visible{outline:3px solid #93c5fd;outline-offset:3px}
.mxr-fab .mxr-logo{width:30px;height:30px;display:block;pointer-events:none}
.mxr-badge{position:absolute;right:-3px;top:-3px;box-sizing:border-box;min-width:22px;padding:0 5px;background:#dc2626;color:#fff;font:600 13px/22px system-ui,sans-serif;text-align:center;border-radius:99px;box-shadow:0 0 0 2px #fff}
.mxr-badge[hidden]{display:none}
@@media (max-width:899px),(pointer:coarse){
.mxr-fab{--mt:env(safe-area-inset-top,0px);--mr:env(safe-area-inset-right,0px);--mb:env(safe-area-inset-bottom,0px);--ml:env(safe-area-inset-left,0px);--w:22px;--h:56px;top:calc(var(--mt) + (100% - var(--mt) - var(--mb) - var(--h)) * var(--mxr-p,.66));border-radius:16px 0 0 16px;box-shadow:0 2px 12px #14306b59}
.mxr-fab[data-edge=left]{border-radius:0 16px 16px 0}
.mxr-fab[data-edge=top]{--w:56px;--h:22px;border-radius:0 0 16px 16px}
.mxr-fab[data-edge=bottom]{--w:56px;--h:22px;top:auto;border-radius:16px 16px 0 0}
.mxr-fab .mxr-logo{width:18px;height:18px}
.mxr-fab[data-news]{--w:50px;--h:56px}
.mxr-fab[data-news][data-edge=top],.mxr-fab[data-news][data-edge=bottom]{--w:56px;--h:50px}
.mxr-fab[data-news] .mxr-logo{width:32px;height:32px}
.mxr-fab .mxr-badge{right:auto;left:-9px;top:-7px}
.mxr-fab[data-edge=left] .mxr-badge{left:auto;right:-9px}
.mxr-fab[data-edge=top] .mxr-badge{top:auto;bottom:-9px}
}
.mxr-fab.mxr-drag{--w:56px;--h:56px;right:auto;bottom:auto;border-radius:50%;cursor:grabbing;transition:none}
.mxr-fab.mxr-drag .mxr-logo{width:34px;height:34px}
.mxr-fab.mxr-away{opacity:0;visibility:hidden}
@@media (prefers-reduced-motion:reduce){.mxr-win *,.mxr-fab{transition:none!important}}
@@media print{.mxr-fab{display:none}}
</style>
@endonce
