const { useState, useMemo, useEffect, useRef } = React;

const makeIcon = (paths) => (props) => (
  <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">{paths}</svg>
);
const Shield = makeIcon(<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>);
const Sword = makeIcon(<><polyline points="14.5 17.5 3 6 3 3 6 3 17.5 14.5"/><line x1="13" x2="19" y1="19" y2="13"/><line x1="16" x2="20" y1="16" y2="20"/><line x1="19" x2="21" y1="21" y2="19"/></>);
const Trophy = makeIcon(<><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></>);
const Coins = makeIcon(<><circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/></>);
const Users = makeIcon(<><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></>);
const Plus = makeIcon(<><path d="M5 12h14"/><path d="M12 5v14"/></>);
const AlertCircle = makeIcon(<><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></>);
const LogOut = makeIcon(<><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></>);
const User = makeIcon(<><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></>);
const Wand2 = makeIcon(<><path d="m21.64 3.64-1.28-1.28a1.21 1.21 0 0 0-1.72 0L2.36 18.64a1.21 1.21 0 0 0 0 1.72l1.28 1.28a1.2 1.2 0 0 0 1.72 0L21.64 5.36a1.2 1.2 0 0 0 0-1.72Z"/><path d="m14 7 3 3"/><path d="M5 6v4"/><path d="M19 14v4"/><path d="M10 2v2"/><path d="M7 8H3"/><path d="M21 16h-4"/><path d="M11 3H9"/></>);
const Crown = makeIcon(<path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/>);
const Trash2 = makeIcon(<><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></>);
const Check = makeIcon(<polyline points="20 6 9 17 4 12"/>);
const Rocket = makeIcon(<><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/></>);
const Pencil = makeIcon(<path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>);
const Archive = makeIcon(<><rect x="2" y="3" width="20" height="5" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/></>);
const Skull = makeIcon(<><path d="m12.5 17-.5-1-.5 1h1z"/><path d="M15 22a1 1 0 0 0 1-1v-1a2 2 0 0 0 1.56-3.25 8 8 0 1 0-11.12 0A2 2 0 0 0 8 20v1a1 1 0 0 0 1 1z"/><circle cx="15" cy="12" r="1"/><circle cx="9" cy="12" r="1"/></>);
const Flame = makeIcon(<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>);
const Gem = makeIcon(<><path d="M6 3h12l4 6-10 13L2 9Z"/><path d="M11 3 8 9l4 13 4-13-3-6"/><path d="M2 9h20"/></>);
const Star = makeIcon(<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>);
const Moon = makeIcon(<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>);
const Zap = makeIcon(<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>);
const Cpu = makeIcon(<><rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M15 2v2"/><path d="M15 20v2"/><path d="M2 15h2"/><path d="M2 9h2"/><path d="M20 15h2"/><path d="M20 9h2"/><path d="M9 2v2"/><path d="M9 20v2"/></>);
const Bot = makeIcon(<><path d="M12 8V4H8"/><rect x="4" y="8" width="16" height="12" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/></>);
const Eye = makeIcon(<><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></>);
const MessageSquare = makeIcon(<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>);
const Clock = makeIcon(<><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></>);
const Terminal = makeIcon(<><polyline points="4 17 10 11 4 5"/><line x1="12" x2="20" y1="19" y2="19"/></>);

const DEFAULT_CLASS = `${FANTASY_CLASSES[0]} | ${CYBERPUNK_CLASSES[0]}`;

const STATUS_COLUMNS = [
  { id: 'DO_ZROBIENIA', label: 'Do Zrobienia' },
  { id: 'W_TRAKCIE', label: 'W Trakcie' },
  { id: 'DO_WERYFIKACJI', label: 'Do Weryfikacji' },
  { id: 'ZAKONCZONE', label: 'Zakończone' }
];

const NUMERIC_KEYS = {
  uzytkownicy: ['id_uzytkownika'],
  gildie: ['id_gildii'],
  czlonkowie_gildii: ['id_czlonka', 'id_uzytkownika', 'id_gildii', 'punkty_xp', 'wirtualna_waluta'],
  zadania: ['id_zadania', 'id_gildii', 'utworzone_przez', 'nagroda_xp', 'nagroda_waluta', 'zarchiwizowane'],
  przypisanie_zadan: ['id_czlonka', 'id_zadania'],
  komentarze: ['id_komentarza', 'id_zadania', 'id_czlonka']
};
const EMPTY_DATA = { ...Object.fromEntries(Object.keys(NUMERIC_KEYS).map((k) => [k, []])), statystyki: {} };
const normalizeData = (raw) => ({
  ...Object.fromEntries(Object.entries(NUMERIC_KEYS).map(([table, keys]) => [
    table,
    (raw?.[table] || []).map((row) => { const o = { ...row }; keys.forEach((k) => { if (o[k] != null) o[k] = Number(o[k]); }); return o; })
  ])),
  statystyki: raw?.statystyki && !Array.isArray(raw.statystyki) ? raw.statystyki : {}
});

const THEMES = {
  DEFAULT: {
    dark: false, font: 'font-sans',
    appBg: 'bg-gray-50 text-gray-900',
    header: 'bg-white border-gray-200 text-gray-900',
    card: 'bg-white border-gray-300 text-gray-900',
    inset: 'bg-gray-100 border-gray-300 text-gray-900',
    field: 'bg-white border-gray-400 text-gray-900 placeholder:text-gray-500',
    line: 'border-gray-200', divide: 'divide-gray-200',
    muted: 'text-gray-600', chip: 'bg-gray-200', track: 'bg-gray-200', bar: 'bg-blue-600',
    btn: 'bg-blue-600 hover:bg-blue-700 text-white',
    link: 'text-blue-700', tabActive: 'border-blue-600 text-blue-700',
    danger: 'text-red-700 border-red-700 hover:bg-red-700 hover:text-white'
  },
  FANTASY: {
    dark: false, font: 'font-serif',
    appBg: 'bg-[#f4ebd8] text-[#3e2723]',
    header: 'bg-[#e6cda3] border-[#8d6e63] text-[#3e2723]',
    card: 'bg-[#fff8e1] border-[#bcaaa4] text-[#3e2723]',
    inset: 'bg-[#f3e5c0] border-[#d7ccc8] text-[#3e2723]',
    field: 'bg-[#fffdf5] border-[#8d6e63] text-[#3e2723] placeholder:text-[#8d6e63]',
    line: 'border-[#d7ccc8]', divide: 'divide-[#d7ccc8]',
    muted: 'text-[#6d4c41]', chip: 'bg-[#e6cda3]', track: 'bg-[#e6cda3]', bar: 'bg-[#5d4037]',
    btn: 'bg-[#5d4037] hover:bg-[#4e342e] text-white',
    link: 'text-[#5d4037]', tabActive: 'border-[#5d4037] text-[#5d4037]',
    danger: 'text-red-800 border-red-800 hover:bg-red-800 hover:text-white'
  },
  CYBERPUNK: {
    dark: true, font: 'font-mono',
    appBg: 'bg-gray-900 text-cyan-50',
    header: 'bg-gray-800 border-cyan-800 text-cyan-50',
    card: 'bg-gray-800 border-cyan-900 text-cyan-50',
    inset: 'bg-gray-900 border-cyan-900 text-cyan-50',
    field: 'bg-gray-900 border-cyan-800 text-cyan-50 placeholder:text-slate-400',
    line: 'border-cyan-900', divide: 'divide-cyan-900',
    muted: 'text-slate-300', chip: 'bg-gray-700', track: 'bg-gray-700', bar: 'bg-cyan-400',
    btn: 'bg-cyan-600 hover:bg-cyan-500 text-gray-950 font-bold',
    link: 'text-cyan-300', tabActive: 'border-cyan-400 text-cyan-300',
    danger: 'text-red-400 border-red-400 hover:bg-red-500 hover:text-white'
  }
};

const GUILD_BACKGROUNDS = {
  burgund:  { bg: 'bg-gradient-to-br from-stone-800 via-rose-950 to-stone-900', text: 'text-stone-100', line: 'border-stone-500' },
  las:      { bg: 'bg-gradient-to-br from-stone-800 via-emerald-950 to-stone-900', text: 'text-stone-100', line: 'border-stone-500' },
  mglawica: { bg: 'bg-gradient-to-br from-zinc-900 via-violet-950 to-zinc-950', text: 'text-zinc-100', line: 'border-zinc-600' },
  warownia: { bg: 'bg-gradient-to-br from-slate-800 via-slate-900 to-stone-950', text: 'text-slate-100', line: 'border-slate-500' },
  lochy:    { bg: 'bg-gradient-to-br from-neutral-900 via-stone-800 to-neutral-950', text: 'text-stone-100', line: 'border-stone-500' },
  blok:     { bg: 'bg-gradient-to-br from-zinc-950 via-neutral-900 to-black', text: 'text-zinc-100', line: 'border-zinc-600' },
  rdza:     { bg: 'bg-gradient-to-br from-zinc-900 via-orange-950 to-zinc-950', text: 'text-zinc-100', line: 'border-zinc-600' }
};
const LEGACY_BACKGROUNDS = {
  'bg-gradient-to-br from-amber-50 via-orange-50 to-yellow-100 text-stone-900': 'burgund',
  'bg-gradient-to-br from-emerald-50 via-teal-50 to-cyan-100 text-teal-950': 'las',
  'bg-gradient-to-br from-slate-900 via-indigo-950 to-cyan-950 text-cyan-50': 'mglawica'
};
const resolveBgKey = (v) => (!v ? null : GUILD_BACKGROUNDS[v] ? v : LEGACY_BACKGROUNDS[v] || null);

const buildTheme = (globalTheme, bgKey) => {
  const key = globalTheme === 'SCIFI' ? 'CYBERPUNK' : THEMES[globalTheme] ? globalTheme : 'DEFAULT';
  const base = THEMES[key];
  const bg = bgKey ? GUILD_BACKGROUNDS[bgKey] : null;
  return {
    ...base,
    logoType: key,
    appBg: `${bg ? `${bg.bg} ${bg.text}` : base.appBg} ${base.font}`,
    gold: base.dark ? 'text-amber-400' : 'text-amber-700',
    pageDark: bg ? true : base.dark,
    pageLine: bg ? bg.line : base.line
  };
};

const nickClass = (cls, dark) => (cls ? cls.replace(/text-(\w+)-500/g, dark ? 'text-$1-300' : 'text-$1-800') : 'font-medium');

const AVATARS = {
  crown: [Crown, 'text-amber-800', 'text-amber-400'],
  sword: [Sword, 'text-rose-700', 'text-rose-400'],
  wand: [Wand2, 'text-purple-700', 'text-purple-400'],
  rocket: [Rocket, 'text-cyan-800', 'text-cyan-400'],
  shield: [Shield, 'text-blue-700', 'text-blue-400'],
  skull: [Skull, 'text-slate-700', 'text-slate-300'],
  flame: [Flame, 'text-orange-700', 'text-orange-400'],
  gem: [Gem, 'text-sky-700', 'text-sky-400'],
  star: [Star, 'text-yellow-700', 'text-yellow-300'],
  moon: [Moon, 'text-indigo-700', 'text-indigo-300'],
  zap: [Zap, 'text-yellow-700', 'text-yellow-300'],
  cpu: [Cpu, 'text-emerald-700', 'text-emerald-400'],
  bot: [Bot, 'text-fuchsia-700', 'text-fuchsia-400'],
  eye: [Eye, 'text-violet-700', 'text-violet-400'],
  terminal: [Terminal, 'text-lime-800', 'text-lime-400']
};
function AvatarIcon({ name, size = 'w-4 h-4', dark }) {
  const entry = AVATARS[name];
  if (!entry) return <User className={`${size} opacity-70`} />;
  const [Icon, light, night] = entry;
  return <Icon className={`${size} ${dark ? night : light}`} />;
}

const getLevel = (xp) => Math.floor((Number(xp) || 0) / 100) + 1;
const getProgress = (xp) => (Number(xp) || 0) % 100;
const getCurrentClass = (klasa, themeKey) => {
  if (!klasa) return '';
  const parts = klasa.split(' | ');
  return themeKey === 'FANTASY' || themeKey === 'DEFAULT' ? parts[0] || '' : parts[1] || parts[0] || '';
};

        const STATUS_DOT = { DO_ZROBIENIA: 'bg-slate-400', W_TRAKCIE: 'bg-sky-500', DO_WERYFIKACJI: 'bg-amber-500', ZAKONCZONE: 'bg-emerald-500' };
const STATUS_LABEL = Object.fromEntries(STATUS_COLUMNS.map((c) => [c.id, c.label]));
const SUBTASK_LABEL = { DO_ZROBIENIA: 'Do zrobienia', W_TRAKCIE: 'W trakcie', ZAKONCZONE: 'Zakończone' };
const fmtDate = (v) => {
  if (!v) return '';
  const d = new Date(String(v).replace(' ', 'T'));
  return isNaN(d) ? '' : d.toLocaleDateString('pl-PL', { day: 'numeric', month: 'short', year: 'numeric' });
};

const PRIORITIES = {
  NISKI: { label: 'Niski', rank: 0 },
  SREDNI: { label: 'Średni', rank: 1 },
  WYSOKI: { label: 'Wysoki', rank: 2 },
  KRYTYCZNY: { label: 'Krytyczny', rank: 3 }
};
const PRIORITY_PRESETS = { NISKI: [50, 25], SREDNI: [100, 50], WYSOKI: [150, 75], KRYTYCZNY: [250, 125] };
const PRIORITY_ORDER = Object.keys(PRIORITIES);

const TONE = {
  late: ['text-red-800 border-red-700', 'text-red-300 border-red-400'],
  soon: ['text-amber-900 border-amber-700', 'text-amber-300 border-amber-400'],
  ok: ['text-gray-600 border-gray-300', 'text-slate-300 border-slate-600'],
  low: ['text-slate-600 border-slate-400', 'text-slate-300 border-slate-500']
};
const toneClass = (tone, dark) => TONE[tone][dark ? 1 : 0];
const priorityTone = (rank) => (rank >= 3 ? 'late' : rank === 2 ? 'soon' : 'low');

const plDays = (n) => (n === 1 ? 'dzień' : 'dni');
const daysLeft = (termin) => {
  if (!termin) return null;
  const d = new Date(`${String(termin).slice(0, 10)}T00:00:00`);
  const today = new Date(); today.setHours(0, 0, 0, 0);
  return Math.round((d - today) / 86400000);
};
const deadlineInfo = (termin) => {
  const d = daysLeft(termin);
  if (d === null || isNaN(d)) return null;
  if (d < 0) return { d, tone: 'late', label: `Po terminie: ${-d} ${plDays(-d)}` };
  if (d === 0) return { d, tone: 'soon', label: 'Termin: dziś' };
  if (d === 1) return { d, tone: 'soon', label: 'Termin: jutro' };
  if (d === 2) return { d, tone: 'soon', label: 'Termin: pojutrze' };
  return { d, tone: 'ok', label: `Termin: ${fmtDate(`${String(termin).slice(0, 10)}T00:00:00`)}` };
};
const byUrgency = (a, b) =>
  (PRIORITIES[b.priorytet]?.rank ?? 1) - (PRIORITIES[a.priorytet]?.rank ?? 1) ||
  String(a.termin || '9999').localeCompare(String(b.termin || '9999')) ||
  a.id_zadania - b.id_zadania;

const achievementValue = (a, stats) => Number(stats?.[a.metryka]) || 0;
const unlockedIds = (stats) => ACHIEVEMENTS.filter((a) => achievementValue(a, stats) >= a.prog).map((a) => a.id);
const fmtDateTime = (v) => {
  if (!v) return '';
  const d = new Date(String(v).replace(' ', 'T'));
  return isNaN(d) ? '' : d.toLocaleString('pl-PL', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
};

const BTN = 'rounded-md font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed';
const INPUT = 'w-full px-3 py-2 border rounded-md text-sm';

function Logo({ type, big = false }) {
  return <img src={`materialy/logo-${type === 'CYBERPUNK' ? 'cyberpunk' : 'fantasy'}.svg`} alt="Logo e-Gildia" className={`shrink-0 ${big ? 'w-20 h-[88px]' : 'w-10 h-11'}`} />;
}

function Bar({ t, pct, h = 'h-2', label }) {
  return (
    <div className={`w-full ${h} rounded-full overflow-hidden ${t.track}`} {...(label ? { role: 'progressbar', 'aria-valuenow': Math.round(pct), 'aria-valuemin': 0, 'aria-valuemax': 100, 'aria-label': label } : { 'aria-hidden': true })}>
      <div className={`h-full ${t.bar}`} style={{ width: `${Math.min(100, pct)}%` }} />
    </div>
  );
}

function Modal({ title, onClose, t, children, size }) {
  useEffect(() => {
    const onKey = (e) => e.key === 'Escape' && onClose();
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [onClose]);
  return (
    <div className="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4 overflow-y-auto">
      <div role="dialog" aria-modal="true" aria-label={title} className={`border rounded-lg shadow-xl w-full ${size === 'wide' ? 'max-w-2xl' : 'max-w-lg'} p-6 space-y-4 ${t.card}`}>
        <div className={`flex justify-between items-center border-b pb-3 ${t.line}`}>
          <h3 className="font-bold text-lg">{title}</h3>
          <button type="button" onClick={onClose} aria-label="Zamknij okno" className="px-2">✕</button>
        </div>
        {children}
      </div>
    </div>
  );
}

function RewardInputs({ xp, gold, onXp, onGold, t, bold }) {
  return (
    <div className="grid grid-cols-2 gap-3">
      <div>
        <label className={`text-xs block mb-1 ${bold ? 'font-semibold' : ''}`}>Nagroda XP</label>
        <input type="number" min="0" value={xp} onChange={(e) => onXp(e.target.value)} className={`${INPUT} py-1.5 ${t.field}`} />
      </div>
      <div>
        <label className={`text-xs block mb-1 ${bold ? 'font-semibold' : ''}`}>Nagroda Złota</label>
        <input type="number" min="0" value={gold} onChange={(e) => onGold(e.target.value)} className={`${INPUT} py-1.5 ${t.field}`} />
      </div>
    </div>
  );
}

function AssignmentsEditor({ value, onChange, members, t, defaultStatus }) {
  const patch = (idx, p) => onChange(value.map((x, i) => (i === idx ? { ...x, ...p } : x)));
  const addRow = () => {
    const free = members.find((m) => !value.some((a) => a.id_czlonka === m.id_czlonka)) || members[0];
    onChange([...value, { id_czlonka: free?.id_czlonka, czynnosc: '', ...(defaultStatus ? { status_zad: defaultStatus } : {}) }]);
  };
  return (
    <div className="space-y-2">
      <div className="flex justify-between items-center">
        <span className="text-xs font-semibold">Przypisz członków:</span>
        <button type="button" onClick={addRow} className={`text-xs underline ${t.link}`}>+ Dodaj obowiązek</button>
      </div>
      {value.map((a, idx) => (
        <div key={idx} className="flex gap-2">
          <select aria-label="Członek" value={a.id_czlonka} onChange={(e) => patch(idx, { id_czlonka: Number(e.target.value) })} className={`px-2 py-1 text-xs rounded border w-1/3 ${t.field}`}>
            {members.map((m) => <option key={m.id_czlonka} value={m.id_czlonka}>{m.user?.nazwa_uzytkownika}</option>)}
          </select>
          <input type="text" aria-label="Obowiązek" placeholder="Obowiązek..." value={a.czynnosc} onChange={(e) => patch(idx, { czynnosc: e.target.value })} className={`flex-1 px-2 py-1 text-xs rounded border ${t.field}`} />
          <button type="button" aria-label="Usuń obowiązek" onClick={() => onChange(value.filter((_, i) => i !== idx))} className={`px-1 font-bold ${t.danger.split(' ')[0]}`}>✕</button>
        </div>
      ))}
    </div>
  );
}

function DeadlineFields({ termin, priorytet, onTermin, onPriorytet, t }) {
  return (
    <div className="grid grid-cols-2 gap-3">
      <div>
        <label htmlFor="task-termin" className="text-xs block mb-1">Termin (opcjonalnie)</label>
        <input id="task-termin" type="date" value={termin} onChange={(e) => onTermin(e.target.value)} className={`${INPUT} py-1.5 ${t.field}`} />
      </div>
      <div>
        <label htmlFor="task-priorytet" className="text-xs block mb-1">Priorytet</label>
        <select id="task-priorytet" value={priorytet} onChange={(e) => onPriorytet(e.target.value)} className={`${INPUT} py-1.5 ${t.field}`}>
          {PRIORITY_ORDER.map((p) => <option key={p} value={p}>{PRIORITIES[p].label}</option>)}
        </select>
      </div>
      {termin && <p className={`col-span-2 text-[11px] -mt-1 ${t.muted}`}>Oddanie zadania do końca tego dnia daje premię +{ON_TIME_BONUS_PERCENT}% XP i złota.</p>}
    </div>
  );
}

function NewTaskModal({ t, members, onClose, onSubmit, onThemeChange, onGenerate }) {
  const [form, setForm] = useState({ title: '', basic: '', ai: '', theme: 'FANTASY', xp: 100, gold: 50, termin: '', priorytet: 'SREDNI', assignments: [] });
  const [generating, setGenerating] = useState(false);
  const [aiNote, setAiNote] = useState('');
  const set = (k) => (v) => setForm((f) => ({ ...f, [k]: v }));
  const setPriority = (p) => setForm((f) => ({ ...f, priorytet: p, xp: PRIORITY_PRESETS[p][0], gold: PRIORITY_PRESETS[p][1] }));

  const generate = async () => {
    setGenerating(true);
    const res = await onGenerate({ tytul: form.title.trim(), opis: form.basic.trim(), theme: form.theme });
    setGenerating(false);
    if (res?.success) {
      set('ai')(res.text);
      setAiNote(res.source === 'llm' ? 'Fabuła wygenerowana przez model językowy. Możesz ją dowolnie poprawić.' : `${res.note || 'Użyto szablonu.'}`);
    }
  };

  return (
    <Modal title="Nowe Zadanie" onClose={onClose} t={t}>
      <form onSubmit={(e) => { e.preventDefault(); if (form.title.trim()) onSubmit(form); }} className="space-y-4">
        <input type="text" required aria-label="Tytuł zadania" placeholder="Tytuł zadania" value={form.title} onChange={(e) => set('title')(e.target.value)} className={`${INPUT} ${t.field}`} />
        <textarea rows={2} aria-label="Opis techniczny" placeholder="Opis techniczny" value={form.basic} onChange={(e) => set('basic')(e.target.value)} className={`${INPUT} ${t.field}`} />

        <div className={`p-3 rounded-lg border space-y-2 ${t.inset}`}>
          <div className="flex justify-between items-center gap-2">
            <span className="text-xs font-semibold">Klimat zadania i szablonu:</span>
            <div className="flex gap-2">
              <select aria-label="Klimat zadania" value={form.theme} onChange={(e) => { set('theme')(e.target.value); onThemeChange(e.target.value); }} className={`px-2 py-1 text-xs rounded border ${t.field}`}>
                <option value="FANTASY">Fantasy (Średniowiecze)</option>
                <option value="CYBERPUNK">Cyberpunk</option>
                <option value="DEFAULT">Standardowy</option>
              </select>
              <button type="button" onClick={generate} disabled={generating || !form.title.trim()} className={`px-2.5 py-1 text-xs rounded border disabled:opacity-50 ${t.field}`}>{generating ? 'Generuję…' : 'Generuj AI'}</button>
            </div>
          </div>
          <textarea rows={3} aria-label="Opis fabularny" placeholder="Opis fabularny..." value={form.ai} onChange={(e) => set('ai')(e.target.value)} className={`w-full px-2 py-1.5 border rounded text-xs italic ${t.field}`} />
          {aiNote && <p className={`text-[11px] ${t.muted}`}>{aiNote}</p>}
        </div>

        <DeadlineFields termin={form.termin} priorytet={form.priorytet} onTermin={set('termin')} onPriorytet={setPriority} t={t} />
        <RewardInputs xp={form.xp} gold={form.gold} onXp={set('xp')} onGold={set('gold')} t={t} />
        <AssignmentsEditor value={form.assignments} onChange={set('assignments')} members={members} t={t} />
        <button type="submit" className={`w-full py-2 text-sm mt-2 ${BTN} ${t.btn}`}>Dodaj zadanie</button>
      </form>
    </Modal>
  );
}

function EditTaskModal({ t, task, initialAssignments, members, onClose, onSubmit }) {
  const [form, setForm] = useState({
    title: task.tytul, basic: task.opis_podstawowy || '', xp: task.nagroda_xp, gold: task.nagroda_waluta,
    termin: task.termin ? String(task.termin).slice(0, 10) : '', priorytet: task.priorytet || 'SREDNI', assignments: initialAssignments
  });
  const set = (k) => (v) => setForm((f) => ({ ...f, [k]: v }));
  return (
    <Modal title="Edytuj Zadanie" onClose={onClose} t={t}>
      <form onSubmit={(e) => { e.preventDefault(); if (form.title.trim()) onSubmit(form); }} className="space-y-4">
        <input type="text" required aria-label="Tytuł zadania" placeholder="Tytuł zadania" value={form.title} onChange={(e) => set('title')(e.target.value)} className={`${INPUT} font-semibold ${t.field}`} />
        <textarea rows={2} aria-label="Opis techniczny" placeholder="Opis techniczny" value={form.basic} onChange={(e) => set('basic')(e.target.value)} className={`${INPUT} ${t.field}`} />
        <DeadlineFields termin={form.termin} priorytet={form.priorytet} onTermin={set('termin')} onPriorytet={set('priorytet')} t={t} />
        <RewardInputs xp={form.xp} gold={form.gold} onXp={set('xp')} onGold={set('gold')} t={t} bold />
        <AssignmentsEditor value={form.assignments} onChange={set('assignments')} members={members} t={t} defaultStatus="DO_ZROBIENIA" />
        <button type="submit" className={`w-full py-2 text-sm mt-2 ${BTN} ${t.btn}`}>Zapisz zmiany</button>
      </form>
    </Modal>
  );
}

function TaskDetailModal({ t, task, assigns, membersById, comments, me, isGM, onClose, onAdd, onDelete }) {
  const [text, setText] = useState('');
  const [busy, setBusy] = useState(false);
  const archived = !!task.zarchiwizowane;
  const prio = PRIORITIES[task.priorytet] || PRIORITIES.SREDNI;
  const dl = task.status !== 'ZAKONCZONE' ? deadlineInfo(task.termin) : null;

  const submit = async (e) => {
    e.preventDefault();
    if (!text.trim() || busy) return;
    setBusy(true);
    const ok = await onAdd(task.id_zadania, text.trim());
    setBusy(false);
    if (ok) setText('');
  };

  return (
    <Modal title={task.tytul} onClose={onClose} t={t} size="wide">
      <div className="space-y-4 text-sm">
        <div className="flex flex-wrap items-center gap-1.5 text-[11px] font-medium">
          <span className={`px-2 py-0.5 rounded-full ${t.chip}`}>{STATUS_LABEL[task.status]}{archived ? ' · archiwum' : ''}</span>
          <span className={`px-1.5 py-0.5 rounded border ${toneClass(priorityTone(prio.rank), t.dark)}`}>Priorytet: {prio.label}</span>
          {task.termin && <span className={`px-1.5 py-0.5 rounded border ${toneClass(dl ? dl.tone : 'ok', t.dark)}`}>{dl ? dl.label : `Termin: ${fmtDate(`${String(task.termin).slice(0, 10)}T00:00:00`)}`}</span>}
          <span className={`px-1.5 py-0.5 rounded border flex items-center gap-1 ${t.line}`}><Trophy className="w-3 h-3" /> {task.nagroda_xp}</span>
          <span className={`px-1.5 py-0.5 rounded border flex items-center gap-1 ${t.line}`}><Coins className="w-3 h-3" /> {task.nagroda_waluta}</span>
        </div>

        {task.opis_fabularny_ai && <p className={`italic leading-relaxed ${t.muted}`}>{task.opis_fabularny_ai}</p>}
        {task.opis_podstawowy && <p className="leading-relaxed whitespace-pre-wrap">{task.opis_podstawowy}</p>}

        {assigns.length > 0 && (
          <ul className={`divide-y border rounded-lg ${t.line} ${t.divide}`}>
            {assigns.map((a) => (
              <li key={a.id_czlonka} className="px-3 py-2 flex items-center justify-between gap-3 text-xs">
                <span><strong className={nickClass(membersById.get(a.id_czlonka)?.kolor_nicku, t.dark)}>{membersById.get(a.id_czlonka)?.user?.nazwa_uzytkownika}</strong> <span className={t.muted}>{a.czynnosc}</span></span>
                <span className={`shrink-0 px-2 py-0.5 rounded-full ${t.chip}`}>{SUBTASK_LABEL[a.status_zad]}</span>
              </li>
            ))}
          </ul>
        )}

        <div className={`pt-3 border-t space-y-3 ${t.line}`}>
          <h4 className="font-semibold">Komentarze ({comments.length})</h4>
          {comments.length === 0 && <p className={`text-xs ${t.muted}`}>Nikt jeszcze nic nie napisał. Zostaw notatkę albo zadaj pytanie zespołowi.</p>}
          <ul className="space-y-3 max-h-64 overflow-y-auto pr-1">
            {comments.map((c) => {
              const author = membersById.get(c.id_czlonka);
              const canDelete = isGM || (me && c.id_czlonka === me.id_czlonka);
              return (
                <li key={c.id_komentarza} className={`rounded-lg border p-3 ${t.inset}`}>
                  <div className="flex items-center justify-between gap-2 text-xs mb-1">
                    <span><strong className={author ? nickClass(author.kolor_nicku, t.dark) : t.muted}>{author?.user?.nazwa_uzytkownika || 'Były członek'}</strong> <span className={t.muted}>· {fmtDateTime(c.data_utworzenia)}</span></span>
                    {canDelete && !archived && <button type="button" onClick={() => onDelete(c.id_komentarza)} className={`text-[11px] underline ${t.danger.split(' ')[0]}`} aria-label="Usuń komentarz">Usuń</button>}
                  </div>
                  <p className="text-sm whitespace-pre-wrap break-words leading-relaxed">{c.tresc}</p>
                </li>
              );
            })}
          </ul>

          {archived ? (
            <p className={`text-xs ${t.muted}`}>Zadanie jest w archiwum, więc komentarze są zamknięte.</p>
          ) : (
            <form onSubmit={submit} className="flex gap-2 items-start">
              <textarea rows={2} maxLength={1000} aria-label="Nowy komentarz" placeholder="Napisz komentarz…" value={text} onChange={(e) => setText(e.target.value)}
                onKeyDown={(e) => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) submit(e); }} className={`flex-1 ${INPUT} ${t.field}`} />
              <button type="submit" disabled={busy || !text.trim()} className={`px-4 py-2 text-sm ${BTN} ${t.btn}`}>Wyślij</button>
            </form>
          )}
        </div>
      </div>
    </Modal>
  );
}

const TEST_ACCOUNTS = [
  { login: 'admin', pass: 'admin123', label: 'Mistrz Gry' },
  { login: 'czlonek1', pass: 'gracz123', label: 'Gracz' },
  { login: 'czlonek2', pass: 'gracz123', label: 'Gracz' }
];

function AuthScreen({ t, onSubmit }) {
  const [mode, setMode] = useState('login');
  const [form, setForm] = useState({ username: '', email: '', password: '', classFantasy: FANTASY_CLASSES[0], classSciFi: CYBERPUNK_CLASSES[0] });
  const set = (k) => (e) => setForm((f) => ({ ...f, [k]: e.target.value }));
  const isLogin = mode === 'login';

  return (
    <div className={`min-h-screen flex items-center justify-center p-4 ${t.appBg}`}>
      <div className={`w-full max-w-4xl border rounded-xl shadow-sm overflow-hidden grid md:grid-cols-2 ${t.card}`}>
        <div className="p-8">
          <div className="flex items-center gap-3 mb-6 md:hidden"><Logo type={t.logoType} /><h1 className="font-pixel font-bold text-xl">e-Gildia</h1></div>
          <div className="flex gap-2 mb-6" role="tablist">
            {[['login', 'Logowanie'], ['register', 'Rejestracja']].map(([id, label]) => (
              <button key={id} type="button" role="tab" aria-selected={mode === id} onClick={() => setMode(id)}
                className={`flex-1 pb-2 text-sm font-semibold border-b-2 ${mode === id ? t.tabActive : `border-transparent ${t.muted}`}`}>{label}</button>
            ))}
          </div>

          <form onSubmit={(e) => { e.preventDefault(); onSubmit(mode, form); }} className="space-y-4">
            {!isLogin && (
              <>
                <div>
                  <label htmlFor="auth-username" className="block text-sm font-medium mb-1">Nazwa użytkownika</label>
                  <input id="auth-username" type="text" required value={form.username} onChange={set('username')} className={`${INPUT} ${t.field}`} />
                </div>
                <fieldset className="space-y-2">
                  <legend className="block text-sm font-medium mb-1">Klasa postaci</legend>
                  <select aria-label="Klasa w klimacie Fantasy" value={form.classFantasy} onChange={set('classFantasy')} className={`${INPUT} ${t.field}`}>
                    {FANTASY_CLASSES.map((c) => <option key={c} value={c}>{c}</option>)}
                  </select>
                  <select aria-label="Klasa w klimacie Cyberpunk" value={form.classSciFi} onChange={set('classSciFi')} className={`${INPUT} ${t.field}`}>
                    {CYBERPUNK_CLASSES.map((c) => <option key={c} value={c}>{c}</option>)}
                  </select>
                  <p className={`text-xs ${t.muted}`}>Wyświetlana klasa zależy od klimatu aktualnej misji. Rolę w gildii nadaje się po dołączeniu.</p>
                </fieldset>
              </>
            )}
            <div>
              <label htmlFor="auth-email" className="block text-sm font-medium mb-1">Login lub Email</label>
              <input id="auth-email" type="text" required autoComplete="username" value={form.email} onChange={set('email')} placeholder="np. admin" className={`${INPUT} ${t.field}`} />
            </div>
            <div>
              <label htmlFor="auth-password" className="block text-sm font-medium mb-1">Hasło</label>
              <input id="auth-password" type="password" required autoComplete={isLogin ? 'current-password' : 'new-password'} value={form.password} onChange={set('password')} placeholder="••••••••" className={`${INPUT} ${t.field}`} />
            </div>
            <button type="submit" className={`w-full py-2.5 ${BTN} ${t.btn}`}>{isLogin ? 'Zaloguj się' : 'Zarejestruj konto'}</button>
          </form>

          {isLogin && (
            <div className={`mt-6 pt-5 border-t text-xs space-y-2 ${t.line}`}>
              <div className="font-semibold">Konta testowe (kliknij, aby wypełnić):</div>
              <div className="grid gap-1.5">
                {TEST_ACCOUNTS.map((a) => (
                  <button key={a.login} type="button" onClick={() => setForm((f) => ({ ...f, email: a.login, password: a.pass }))}
                    className={`p-2 rounded border flex justify-between items-center text-left ${t.line} hover:opacity-80`}>
                    <span><strong>{a.login}</strong> ({a.label})</span>
                    <span className={`px-1.5 py-0.5 rounded ${t.chip}`}>{a.pass}</span>
                  </button>
                ))}
              </div>
            </div>
          )}
        </div>

        <aside className={`hidden md:flex flex-col items-center justify-center text-center gap-4 p-10 border-l ${t.header}`}>
          <Logo type={t.logoType} big />
          <h1 className="font-pixel font-bold text-3xl">e-Gildia</h1>
          <p className={`text-sm ${t.muted}`}>Praca inżynierska Marceli Budny</p>
        </aside>
      </div>
    </div>
  );
}

const FLAVOR = {
  FANTASY: 'Gildia czeka na Twoje czyny, śmiałku.',
  CYBERPUNK: 'Sieć jest online. Zlecenia czekają na realizację.',
  DEFAULT: 'Oto podsumowanie Twojej pracy w zespole.'
};

function StatTile({ label, value, t }) {
  return (
    <div className={`rounded-xl border shadow-sm p-4 ${t.card}`}>
      <div className="text-2xl font-bold tabular-nums">{value}</div>
      <div className={`text-xs mt-1 ${t.muted}`}>{label}</div>
    </div>
  );
}

function HomeTab({ t, themeKey, user, member, guild, isGM, stats, myOpen, ranking, toVerify, alerts, myStats, onGo, onNewTask, onOpenTask }) {
  if (!guild || !member) {
    return (
      <div className={`border shadow-sm rounded-xl p-10 text-center space-y-3 ${t.card}`}>
        <Users className="w-12 h-12 mx-auto opacity-70" />
        <h2 className="text-xl font-bold">Witaj, {user?.nazwa_uzytkownika}!</h2>
        <p className={`text-sm max-w-md mx-auto ${t.muted}`}>Nie należysz jeszcze do żadnej gildii. Dołącz do istniejącej albo załóż własną, a tutaj pojawi się podsumowanie Waszej pracy.</p>
        <button onClick={() => onGo('guild')} className={`px-5 py-2 text-sm ${BTN} ${t.btn}`}>Przejdź do gildii</button>
      </div>
    );
  }
  const next = ACHIEVEMENTS
    .filter((a) => achievementValue(a, myStats) < a.prog)
    .sort((a, b) => achievementValue(b, myStats) / b.prog - achievementValue(a, myStats) / a.prog)[0];

  return (
    <div className="space-y-6">
      <div className={`border shadow-sm rounded-xl p-6 flex flex-col md:flex-row md:items-center gap-6 ${t.card}`}>
        <div className="flex-1 space-y-1">
          <p className={`text-xs font-semibold uppercase tracking-widest ${t.muted}`}>{guild.nazwa}</p>
          <h2 className="text-2xl font-bold">Witaj, <span className={nickClass(member.kolor_nicku, t.dark).replace('font-medium', '')}>{user?.nazwa_uzytkownika}</span></h2>
          <p className={`text-sm ${t.muted}`}>{FLAVOR[themeKey] || FLAVOR.DEFAULT}</p>
        </div>
        <div className="md:w-72 space-y-2">
          <div className="flex justify-between text-xs"><span className="font-semibold">Poziom {getLevel(member.punkty_xp)}</span><span className={t.muted}>{member.punkty_xp} XP</span></div>
          <Bar t={t} pct={getProgress(member.punkty_xp)} />
          <div className="flex items-center gap-1.5 text-sm font-semibold"><Coins className={`w-4 h-4 ${t.gold}`} />{member.wirtualna_waluta} złota</div>
        </div>
      </div>

      {alerts.length > 0 && (
        <div className={`border rounded-xl p-5 space-y-3 shadow-sm ${t.card}`} role="region" aria-label="Terminy">
          <h3 className="font-bold flex items-center gap-2"><Clock className="w-4 h-4" /> Terminy, które się palą</h3>
          <ul className={`divide-y ${t.divide}`}>
            {alerts.slice(0, 5).map(({ task, info }) => (
              <li key={task.id_zadania} className="py-2 flex items-center justify-between gap-3 text-sm">
                <button type="button" onClick={() => onOpenTask(task.id_zadania)} className="truncate text-left hover:underline">{task.tytul}</button>
                <span className={`shrink-0 text-[11px] font-medium px-1.5 py-0.5 rounded border ${toneClass(info.tone, t.dark)}`}>{info.label}</span>
              </li>
            ))}
          </ul>
        </div>
      )}

      <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <StatTile t={t} label="Moje otwarte obowiązki" value={myOpen.length} />
        <StatTile t={t} label="Zadania w trakcie" value={stats.inProgress} />
        <StatTile t={t} label="Czeka na weryfikację" value={stats.toVerify} />
        <StatTile t={t} label="Ukończone zadania" value={stats.done} />
      </div>

      <div className="grid lg:grid-cols-3 gap-6">
        <div className={`lg:col-span-2 border shadow-sm rounded-xl p-6 space-y-4 ${t.card}`}>
          <div className="flex justify-between items-center">
            <h3 className="font-bold">Moje zadania</h3>
            <button onClick={() => onGo('kanban')} className={`text-xs underline ${t.link}`}>Otwórz tablicę</button>
          </div>
          {myOpen.length === 0 ? (
            <p className={`text-sm ${t.muted}`}>Brak otwartych obowiązków. Czas odpocząć albo poprosić Mistrza Gry o nową misję.</p>
          ) : (
            <ul className={`divide-y ${t.divide}`}>
              {myOpen.slice(0, 6).map(({ assign, task }) => {
                const info = deadlineInfo(task.termin);
                return (
                  <li key={task.id_zadania} className="py-3 flex items-start justify-between gap-3">
                    <div className="min-w-0">
                      <button type="button" onClick={() => onOpenTask(task.id_zadania)} className="font-medium text-sm truncate text-left hover:underline block max-w-full">{task.tytul}</button>
                      <div className={`text-xs mt-0.5 ${t.muted}`}>{assign.czynnosc}</div>
                    </div>
                    <div className="shrink-0 flex flex-col items-end gap-1">
                      <span className={`text-[11px] font-semibold px-2 py-0.5 rounded-full ${t.chip}`}>{SUBTASK_LABEL[assign.status_zad]}</span>
                      {info && <span className={`text-[10px] px-1.5 py-0.5 rounded border ${toneClass(info.tone, t.dark)}`}>{info.label}</span>}
                    </div>
                  </li>
                );
              })}
            </ul>
          )}
        </div>

        <div className="space-y-6">
          <div className={`border shadow-sm rounded-xl p-6 space-y-4 ${t.card}`}>
            <h3 className="font-bold">Ranking gildii</h3>
            <ol className="space-y-2">
              {ranking.map((m, i) => (
                <li key={m.id_czlonka} className={`flex items-center gap-3 text-sm rounded-lg px-2 py-1.5 ${m.id_czlonka === member.id_czlonka ? t.inset + ' border' : ''}`}>
                  <span className={`w-5 text-center font-bold tabular-nums ${i === 0 ? '' : t.muted}`}>{i + 1}</span>
                  <span className={`flex-1 truncate ${nickClass(m.kolor_nicku, t.dark)}`}>{m.user?.nazwa_uzytkownika}</span>
                  <span className={`text-xs tabular-nums ${t.muted}`}>LVL {getLevel(m.punkty_xp)} · {m.punkty_xp} XP</span>
                </li>
              ))}
            </ol>
          </div>

          <div className={`border shadow-sm rounded-xl p-6 space-y-3 ${t.card}`}>
            <div className="flex items-center justify-between">
              <h3 className="font-bold">Następne osiągnięcie</h3>
              <button onClick={() => onGo('profile')} className={`text-xs underline ${t.link}`}>Wszystkie</button>
            </div>
            {next ? (
              <div className="space-y-1.5">
                <div className="flex justify-between text-sm"><span className="font-medium">{next.nazwa}</span><span className={`tabular-nums ${t.muted}`}>{achievementValue(next, myStats)}/{next.prog}</span></div>
                <Bar t={t} pct={(achievementValue(next, myStats) / next.prog) * 100} />
                <p className={`text-xs ${t.muted}`}>{next.opis}</p>
              </div>
            ) : (
              <p className={`text-sm ${t.muted}`}>Masz wszystkie osiągnięcia. Gildia ma w Tobie legendę.</p>
            )}
          </div>
        </div>
      </div>

      {isGM && toVerify.length > 0 && (
        <div className={`border shadow-sm rounded-xl p-6 space-y-3 ${t.card}`}>
          <h3 className="font-bold">Czeka na Twoje zatwierdzenie</h3>
          <ul className={`divide-y ${t.divide}`}>
            {toVerify.map((task) => (
              <li key={task.id_zadania} className="py-2.5 flex items-center justify-between gap-3 text-sm">
                <span className="truncate">{task.tytul}</span>
                <span className={`text-xs shrink-0 ${t.muted}`}>{task.nagroda_xp} XP · {task.nagroda_waluta} zł</span>
              </li>
            ))}
          </ul>
          <button onClick={() => onGo('kanban')} className={`px-4 py-2 text-sm ${BTN} ${t.btn}`}>Przejdź do tablicy</button>
        </div>
      )}

      <div className="flex flex-wrap gap-3">
        {isGM && <button onClick={onNewTask} className={`px-4 py-2 text-sm flex items-center gap-2 ${BTN} ${t.btn}`}><Plus className="w-4 h-4" /> Nowe zadanie</button>}
        <button onClick={() => onGo('rewards')} className={`px-4 py-2 text-sm border ${BTN} ${t.line}`}>Sklep nagród</button>
        <button onClick={() => onGo('guild')} className={`px-4 py-2 text-sm border ${BTN} ${t.line}`}>Gildie i zespół</button>
      </div>
    </div>
  );
}

const NAV_TABS = [['home', 'Strona główna'], ['kanban', 'Tablica Kanban'], ['guild', 'Gildie i Zespół'], ['rewards', 'Sklep']];

function Header({ t, tab, setTab, guild, member, user, onLogout }) {
  return (
    <header className={`sticky top-0 z-30 border-b shadow-sm ${t.header}`}>
      <div className="max-w-7xl mx-auto px-6 h-16 flex items-center justify-between">
        <div className="flex items-center gap-8">
          <button onClick={() => setTab('home')} className="flex items-center gap-3" aria-label="e-Gildia – strona główna">
            <Logo type={t.logoType} />
            <span className="font-pixel font-bold text-xl">e-Gildia</span>
          </button>
          <nav className="flex gap-1" aria-label="Główna nawigacja">
            {NAV_TABS.map(([id, label]) => (
              <button key={id} onClick={() => setTab(id)} aria-current={tab === id ? 'page' : undefined}
                className={`px-3 py-2 text-sm rounded-md ${tab === id ? `font-semibold ${t.chip}` : 'opacity-80 hover:opacity-100'}`}>{label}</button>
            ))}
          </nav>
        </div>

        <div className="flex items-center gap-4">
          {guild && (
            <div className={`flex items-center gap-2 px-3 py-1.5 rounded-md border text-sm font-semibold ${t.inset}`}>
              <AvatarIcon name={guild.avatar_gildii} dark={t.dark} />
              <span>{guild.nazwa}</span>
            </div>
          )}
          {member && (
            <div className={`hidden sm:flex items-center gap-3 text-sm px-3 py-1.5 rounded-md border ${t.line}`}>
              <span className={`text-xs font-bold px-1.5 py-0.5 rounded ${t.chip}`}>{member.rola}</span>
              <span>LVL {getLevel(member.punkty_xp)}</span>
              <span className="flex items-center gap-1 font-semibold"><Coins className={`w-4 h-4 ${t.gold}`} /> {member.wirtualna_waluta}</span>
            </div>
          )}
          <button onClick={() => setTab('profile')} className="flex items-center gap-2 text-sm" aria-label="Profil">
            <div className={`w-7 h-7 rounded-full flex items-center justify-center ${t.chip} ${member?.ramka_profilu || ''}`}>
              <AvatarIcon name={member?.avatar_ikona} dark={t.dark} />
            </div>
            <span className={nickClass(member?.kolor_nicku, t.dark)}>{user?.nazwa_uzytkownika}</span>
          </button>
          <button onClick={onLogout} className="opacity-70 hover:text-red-500 hover:opacity-100" title="Wyloguj" aria-label="Wyloguj">
            <LogOut className="w-5 h-5" />
          </button>
        </div>
      </div>
    </header>
  );
}

function TaskCard({ task, assigns, membersById, me, isGM, t, commentCount, onOpen, onDragStart, onEdit, onDelete, onSubtask, onPickTheme, onArchive }) {
  const done = task.status === 'ZAKONCZONE';
  const prio = PRIORITIES[task.priorytet] || PRIORITIES.SREDNI;
  const dl = done ? null : deadlineInfo(task.termin);
  const finished = assigns.filter((a) => a.status_zad === 'ZAKONCZONE').length;
  return (
    <div
      draggable={!done}
      onDragStart={onDragStart}
      onClick={(e) => { if (!e.target.closest('select, button')) onPickTheme(task.theme || 'DEFAULT'); }}
      className={`p-3.5 rounded-lg border space-y-2.5 transition-shadow hover:shadow-md ${done ? 'cursor-default' : 'cursor-grab'} ${dl && dl.d < 0 ? 'border-l-4 border-l-red-600' : ''} ${t.inset}`}
    >
      <div className="flex justify-between items-start gap-2">
        <button type="button" onClick={() => onOpen(task.id_zadania)} className="font-semibold text-sm leading-snug text-left hover:underline">{task.tytul}</button>
        {isGM && (
          <div className="flex items-center gap-2 flex-shrink-0">
            {!done && <button onClick={(e) => { e.stopPropagation(); onEdit(task); }} className={t.link} aria-label={`Edytuj zadanie: ${task.tytul}`}><Pencil className="w-4 h-4" /></button>}
            <button onClick={(e) => { e.stopPropagation(); onDelete(task); }} className={t.link} aria-label={`Usuń zadanie: ${task.tytul}`}><Trash2 className="w-4 h-4" /></button>
          </div>
        )}
      </div>
      {task.opis_fabularny_ai && <p className={`text-xs italic leading-relaxed ${t.muted}`}>{task.opis_fabularny_ai}</p>}
      <div className="flex items-center gap-2 text-[11px] font-medium">
        <span className={`px-2 py-0.5 rounded border flex items-center gap-1 ${t.line}`}><Trophy className="w-3 h-3" /> {task.nagroda_xp}</span>
        <span className={`px-2 py-0.5 rounded border flex items-center gap-1 ${t.line}`}><Coins className="w-3 h-3" /> {task.nagroda_waluta}</span>
        {assigns.length > 0 && <span className={`ml-auto tabular-nums ${t.muted}`}>{finished}/{assigns.length} gotowe</span>}
      </div>
      <div className="flex flex-wrap items-center gap-1.5 text-[11px] font-medium">
        {prio.rank !== 1 && <span className={`px-1.5 py-0.5 rounded border ${toneClass(priorityTone(prio.rank), t.dark)}`}>{prio.label}</span>}
        {dl && <span title={dl.d >= 0 ? `Oddanie do końca tego dnia daje +${ON_TIME_BONUS_PERCENT}% XP i złota` : 'Termin minął, premia za terminowość przepadła'} className={`px-1.5 py-0.5 rounded border ${toneClass(dl.tone, t.dark)}`}>{dl.label}</span>}
        <button type="button" onClick={() => onOpen(task.id_zadania)} aria-label={`Komentarze: ${commentCount}`} className={`ml-auto flex items-center gap-1 px-1.5 py-0.5 rounded border ${t.line}`}><MessageSquare className="w-3 h-3" />{commentCount}</button>
      </div>
      {assigns.length > 0 && (
        <Bar t={t} h="h-1" pct={(finished / assigns.length) * 100} />
      )}

      {assigns.length > 0 && (
        <div className={`space-y-1.5 pt-2 border-t ${t.line}`}>
          {assigns.map((assign) => {
            const member = membersById.get(assign.id_czlonka);
            const isMe = me?.id_czlonka === assign.id_czlonka;
            return (
              <div key={assign.id_czlonka} className={`text-xs p-2 rounded-md border space-y-1 ${t.card}`}>
                <div className="flex justify-between items-center gap-2">
                  <span className={`font-semibold ${nickClass(member?.kolor_nicku, t.dark)}`}>{member?.user?.nazwa_uzytkownika}</span>
                  <select
                    aria-label={`Status obowiązku: ${member?.user?.nazwa_uzytkownika || ''}`}
                    value={assign.status_zad}
                    disabled={done || (!isGM && !isMe)}
                    onChange={(e) => onSubtask(assign.id_czlonka, task.id_zadania, e.target.value)}
                    className={`text-[11px] border rounded px-1 py-0.5 ${t.field}`}
                  >
                    <option value="DO_ZROBIENIA">Do zrobienia</option>
                    <option value="W_TRAKCIE">W trakcie</option>
                    <option value="ZAKONCZONE">Zakończone</option>
                  </select>
                </div>
                <div className={t.muted}>{assign.czynnosc}</div>
              </div>
            );
          })}
        </div>
      )}

      {done && (
        <div className={`flex items-center justify-between gap-2 pt-2 border-t ${t.line}`}>
          <span className={`text-[11px] ${t.muted}`}>{task.data_zakonczenia ? `Zakończono ${fmtDate(task.data_zakonczenia)}` : 'Zakończone'}</span>
          {isGM && (
            <button onClick={(e) => { e.stopPropagation(); onArchive(task.id_zadania); }}
              className={`text-[11px] font-semibold px-2 py-1 rounded border flex items-center gap-1 ${t.line} hover:opacity-80`}>
              <Archive className="w-3.5 h-3.5" /> Do archiwum
            </button>
          )}
        </div>
      )}
    </div>
  );
}

function ArchiveView({ t, archived, assignsByTask, membersById }) {
  if (archived.length === 0) {
    return (
      <div className={`border border-dashed rounded-xl p-10 text-center space-y-2 ${t.card}`}>
        <Archive className="w-10 h-10 mx-auto opacity-60" />
        <p className="font-semibold">Archiwum jest puste</p>
        <p className={`text-sm ${t.muted}`}>Zakończone zadania, które Mistrz Gry przeniesie do archiwum, trafią tutaj.</p>
      </div>
    );
  }
  return (
    <div className="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
      {archived.map((task) => (
        <article key={task.id_zadania} className={`border shadow-sm rounded-xl p-5 space-y-3 ${t.card}`}>
          <div className="flex justify-between items-start gap-3">
            <h3 className="font-semibold text-sm leading-snug">{task.tytul}</h3>
            <span className={`shrink-0 text-[11px] ${t.muted}`}>{fmtDate(task.data_archiwizacji)}</span>
          </div>
          {task.opis_fabularny_ai && <p className={`text-xs italic leading-relaxed ${t.muted}`}>{task.opis_fabularny_ai}</p>}
          <div className="flex flex-wrap gap-1.5">
            {(assignsByTask.get(task.id_zadania) || []).map((a) => (
              <span key={a.id_czlonka} className={`text-[11px] px-2 py-0.5 rounded-full ${t.chip}`}>{membersById.get(a.id_czlonka)?.user?.nazwa_uzytkownika || '—'}</span>
            ))}
          </div>
          <div className={`flex gap-3 text-[11px] font-medium pt-2 border-t ${t.line}`}>
            <span className="flex items-center gap-1"><Trophy className="w-3 h-3" /> {task.nagroda_xp} XP</span>
            <span className="flex items-center gap-1"><Coins className="w-3 h-3" /> {task.nagroda_waluta}</span>
            {task.data_zakonczenia && <span className={`ml-auto ${t.muted}`}>Zakończono {fmtDate(task.data_zakonczenia)}</span>}
          </div>
        </article>
      ))}
    </div>
  );
}

function KanbanBoard({ t, guild, tasksByStatus, archived, assignsByTask, membersById, me, isGM, commentCounts, onOpen, onNewTask, onMove, onEdit, onDelete, onSubtask, onPickTheme, onArchive, onArchiveAll }) {
  const [draggedId, setDraggedId] = useState(null);
  const [view, setView] = useState('board');
  return (
    <div className="space-y-6">
      <div className="flex flex-wrap justify-between items-center gap-3">
        <div className="flex items-center gap-3">
          <AvatarIcon name={guild?.avatar_gildii} size="w-6 h-6" dark={t.pageDark} />
          <h2 className="text-xl font-bold">{view === 'board' ? 'Tablica Zadań' : 'Archiwum'} – {guild?.nazwa}</h2>
        </div>
        <div className="flex items-center gap-3">
          <div className={`inline-flex rounded-md border p-0.5 ${t.card}`} role="tablist" aria-label="Widok tablicy">
            {[['board', 'Tablica'], ['archive', `Archiwum (${archived.length})`]].map(([id, label]) => (
              <button key={id} role="tab" aria-selected={view === id} onClick={() => setView(id)}
                className={`px-3 py-1.5 text-xs rounded ${view === id ? `font-semibold ${t.chip}` : 'opacity-80 hover:opacity-100'}`}>{label}</button>
            ))}
          </div>
          {isGM && (
            <button onClick={onNewTask} className={`px-4 py-2 text-sm flex items-center gap-2 ${BTN} ${t.btn}`}>
              <Plus className="w-4 h-4" /> Nowe zadanie
            </button>
          )}
        </div>
      </div>

      {view === 'archive' ? (
        <ArchiveView t={t} archived={archived} assignsByTask={assignsByTask} membersById={membersById} />
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-4 gap-5">
          {STATUS_COLUMNS.map((col) => {
            const tasks = tasksByStatus[col.id];
            return (
              <div key={col.id}
                onDragOver={(e) => e.preventDefault()}
                onDrop={(e) => { e.preventDefault(); if (draggedId) onMove(draggedId, col.id); setDraggedId(null); }}
                className={`rounded-xl border shadow-sm p-4 min-h-[55vh] flex flex-col gap-3 ${t.card}`}
              >
                <div className={`flex justify-between items-center border-b pb-2 ${t.line}`}>
                  <h3 className="font-semibold text-sm flex items-center gap-2">
                    <span className={`w-2 h-2 rounded-full ${STATUS_DOT[col.id]}`} aria-hidden="true" />{col.label}
                  </h3>
                  <span className={`text-xs px-2 py-0.5 rounded-full font-bold tabular-nums ${t.chip}`}>{tasks.length}</span>
                </div>
                {col.id === 'ZAKONCZONE' && tasks.length > 0 && (
                  <div className="flex items-center justify-between gap-2">
                    <span className={`text-[11px] leading-snug ${t.muted}`}>Zakończone zadania można tylko zarchiwizować.</span>
                    {isGM && tasks.length > 1 && (
                      <button onClick={onArchiveAll} className={`shrink-0 text-[11px] font-semibold px-2 py-1 rounded border ${t.line} hover:opacity-80`}>Archiwizuj wszystkie</button>
                    )}
                  </div>
                )}
                {tasks.length === 0 && (
                  <div className={`flex-1 flex items-center justify-center text-xs text-center rounded-lg border border-dashed py-8 ${t.line} ${t.muted}`}>Brak zadań</div>
                )}
                {tasks.map((task) => (
                  <TaskCard key={task.id_zadania} task={task} assigns={assignsByTask.get(task.id_zadania) || []}
                    membersById={membersById} me={me} isGM={isGM} t={t} commentCount={commentCounts.get(task.id_zadania) || 0} onOpen={onOpen}
                    onDragStart={() => setDraggedId(task.id_zadania)} onEdit={onEdit} onDelete={onDelete} onSubtask={onSubtask}
                    onPickTheme={onPickTheme} onArchive={onArchive} />
                ))}
              </div>
            );
          })}
        </div>
      )}
    </div>
  );
}

function GuildTab({ t, themeKey, guilds, myGuildIds, currentGuildId, currentGuild, guildMembers, me, isGM, onEnter, onJoin, onLeave, onCreate, onRoleChange, onRemove }) {
  const [name, setName] = useState('');
  const [desc, setDesc] = useState('');
  return (
    <div className="space-y-8">
      <div className={`border rounded-lg shadow-sm p-6 ${t.card}`}>
        <div className="flex justify-between items-center mb-4">
          <h2 className="text-lg font-bold">Lista Gildii</h2>
          {currentGuildId && (
            <button onClick={() => onLeave(currentGuildId)} className={`px-3 py-1.5 text-xs font-semibold rounded border ${t.danger}`}>
              Opuść gildię ({currentGuild?.nazwa})
            </button>
          )}
        </div>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          {guilds.map((g) => {
            const isMember = myGuildIds.has(g.id_gildii);
            const isCurrent = currentGuildId === g.id_gildii;
            return (
              <div key={g.id_gildii} className={`p-4 rounded-lg border flex flex-col justify-between gap-3 ${t.inset} ${isCurrent ? 'ring-2 ring-blue-500' : ''}`}>
                <div className="flex items-start gap-3">
                  <div className={`w-10 h-10 rounded-lg flex items-center justify-center border shrink-0 ${t.card}`}>
                    <AvatarIcon name={g.avatar_gildii} size="w-6 h-6" dark={t.dark} />
                  </div>
                  <div>
                    <h3 className="font-bold text-sm">{g.nazwa}</h3>
                    <p className={`text-xs mt-1 ${t.muted}`}>{g.opis}</p>
                  </div>
                </div>
                {isMember ? (
                  <button onClick={() => onEnter(g.id_gildii)} disabled={isCurrent} className={`w-full py-1.5 text-xs ${BTN} ${isCurrent ? `border ${t.line}` : t.btn}`}>
                    {isCurrent ? 'Aktywna' : 'Wejdź do gildii'}
                  </button>
                ) : (
                  <button onClick={() => onJoin(g.id_gildii)} className={`w-full py-1.5 text-xs ${BTN} ${t.btn}`}>Dołącz do gildii</button>
                )}
              </div>
            );
          })}
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div className={`border rounded-lg shadow-sm p-6 ${t.card}`}>
          <h3 className="text-base font-bold mb-3">Załóż Nową Gildię</h3>
          <form onSubmit={(e) => { e.preventDefault(); if (name.trim()) { onCreate(name.trim(), desc.trim()); setName(''); setDesc(''); } }} className="space-y-3">
            <input type="text" required aria-label="Nazwa gildii" placeholder="Nazwa gildii" value={name} onChange={(e) => setName(e.target.value)} className={`${INPUT} ${t.field}`} />
            <textarea rows={2} aria-label="Opis gildii" placeholder="Opis gildii" value={desc} onChange={(e) => setDesc(e.target.value)} className={`${INPUT} ${t.field}`} />
            <button type="submit" className={`w-full py-2 text-sm ${BTN} ${t.btn}`}>Utwórz gildię</button>
          </form>
        </div>

        <div className={`lg:col-span-2 border rounded-lg shadow-sm p-6 ${t.card}`}>
          <h3 className="text-base font-bold mb-4">Członkowie Gildii ({currentGuild?.nazwa || 'Brak'})</h3>
          {currentGuildId ? (
            <table className="w-full text-left text-sm">
              <thead>
                <tr className={`border-b ${t.line} ${t.muted}`}>
                  <th className="pb-2 font-semibold">Użytkownik</th>
                  <th className="pb-2 font-semibold">Ranga</th>
                  <th className="pb-2 font-semibold">Klasa (Zależnie od Motywu)</th>
                  <th className="pb-2 font-semibold text-right">Złoto / Akcje</th>
                </tr>
              </thead>
              <tbody className={`divide-y ${t.divide}`}>
                {guildMembers.map((m) => (
                  <tr key={m.id_czlonka}>
                    <td className="py-3">
                      <div className="flex items-center gap-2.5">
                        <div className={`w-8 h-8 rounded-full flex items-center justify-center ${t.chip} ${m.ramka_profilu || ''}`}>
                          <AvatarIcon name={m.avatar_ikona} dark={t.dark} />
                        </div>
                        <div>
                          <div className={nickClass(m.kolor_nicku, t.dark)}>{m.user?.nazwa_uzytkownika}</div>
                          {m.tytul_kosmetyczny && <div className={`text-[11px] italic ${t.muted}`}>« {m.tytul_kosmetyczny} »</div>}
                        </div>
                      </div>
                    </td>
                    <td className="py-3">
                      {isGM ? (
                        <select aria-label={`Rola: ${m.user?.nazwa_uzytkownika}`} value={m.rola} onChange={(e) => onRoleChange(m.id_czlonka, e.target.value)} className={`px-2 py-1 text-xs rounded border ${t.field}`}>
                          <option value="GRACZ">GRACZ</option>
                          <option value="MISTRZ_GRY">MISTRZ_GRY</option>
                        </select>
                      ) : (
                        <span className="text-xs font-semibold">{m.rola}</span>
                      )}
                    </td>
                    <td className="py-3"><span className="text-xs">{getCurrentClass(m.klasa_postaci, themeKey)}</span></td>
                    <td className="py-3 text-right">
                      <span className="font-semibold mr-2">{m.wirtualna_waluta} zł</span>
                      {isGM && m.id_czlonka !== me?.id_czlonka && (
                        <button onClick={() => onRemove(m.id_czlonka)} className={t.danger.split(' ')[0]} aria-label={`Usuń członka: ${m.user?.nazwa_uzytkownika}`}>
                          <Trash2 className="w-4 h-4 inline" />
                        </button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          ) : (
            <p className={`text-sm ${t.muted}`}>Dołącz do gildii, aby zobaczyć członków.</p>
          )}
        </div>
      </div>
    </div>
  );
}

const EQUIP_FIELD = { kolor: 'kolor_nicku', avatar: 'avatar_ikona', ramka: 'ramka_profilu', tytul: 'tytul_kosmetyczny' };
const SHOP_FILTERS = [['all', 'Wszystko'], ['kolor', 'Nicki'], ['avatar', 'Awatary'], ['ramka', 'Ramki'], ['tytul', 'Tytuły'], ['osiag', 'Za osiągnięcia'], ['gildia', 'Gildia']];

const isEquipped = (reward, member, guild) => {
  if (reward.typ === 'gildia_avatar') return guild?.avatar_gildii === reward.wartosc;
  if (reward.typ === 'gildia_tlo') return resolveBgKey(guild?.tlo_szablonu) === reward.wartosc;
  return member?.[EQUIP_FIELD[reward.typ]] === reward.wartosc;
};

function RewardPreview({ reward, t, userName }) {
  const box = `h-14 flex items-center justify-center rounded-lg border ${t.inset}`;
  switch (reward.typ) {
    case 'kolor':
      return <div className={box}><span className={`text-base ${nickClass(reward.wartosc, t.dark)}`}>{userName || 'Twój nick'}</span></div>;
    case 'avatar':
    case 'gildia_avatar':
      return <div className={box}><AvatarIcon name={reward.wartosc} size="w-7 h-7" dark={t.dark} /></div>;
    case 'ramka':
      return (
        <div className={box}>
          <div className={`w-9 h-9 rounded-full flex items-center justify-center ${t.chip} ${reward.wartosc}`}><User className="w-4 h-4 opacity-70" /></div>
        </div>
      );
    case 'tytul':
      return <div className={box}><span className="text-sm italic">« {reward.wartosc} »</span></div>;
    case 'gildia_tlo':
      return <div className={`h-14 rounded-lg border ${t.line} ${GUILD_BACKGROUNDS[reward.wartosc]?.bg || ''}`} aria-hidden="true" />;
    default:
      return null;
  }
}

function ShopTab({ t, member, guild, userName, isGM, ownedIds, unlocked, opisy, onRefresh, onBuy, pageLine }) {
  const [filter, setFilter] = useState('all');
  const [busy, setBusy] = useState(false);
  const gold = Number(member?.wirtualna_waluta) || 0;
  const filters = SHOP_FILTERS.filter(([id]) => id !== 'gildia' || isGM);
  const matches = (r) => (r.cel === 'GRACZ' || isGM) && (filter === 'all' || (filter === 'gildia' ? r.cel === 'GILDIA' : filter === 'osiag' ? !!r.wymaga : r.typ === filter));

  return (
    <div className="space-y-8">
      <div className={`border shadow-sm p-6 rounded-xl space-y-4 ${t.card}`}>
        <div className="flex justify-between items-center gap-4">
          <div>
            <h2 className="text-xl font-bold">Sklep Nagród</h2>
            <p className={`text-sm ${t.muted}`}>
              Wydawaj złoto na nagrody, awatary i kolory nicku. {isGM && 'Mistrz Gry może także kupować herby i tła dla całej gildii.'}{Object.keys(opisy).length > 0 && ' Opisy przedmiotów pisze model AI.'}
            </p>
          </div>
          <div className={`flex items-center gap-2 px-4 py-2 rounded-lg border font-bold text-lg ${t.inset}`}>
            <Coins className={`w-6 h-6 ${t.gold}`} /> {gold}
          </div>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <div className="flex flex-wrap gap-2" role="tablist" aria-label="Kategorie sklepu">
            {filters.map(([id, label]) => (
              <button key={id} role="tab" aria-selected={filter === id} onClick={() => setFilter(id)}
                className={`px-3 py-1 text-xs rounded-full border ${filter === id ? `${t.btn} border-transparent` : `${t.line} hover:opacity-80`}`}>{label}</button>
            ))}
          </div>
          {isGM && (
            <button disabled={busy} onClick={async () => { setBusy(true); await onRefresh(); setBusy(false); }}
              title="Model AI napisze od nowa opisy wszystkich przedmiotów (kilkanaście sekund)"
              className={`ml-auto px-3 py-1 text-xs border ${BTN} ${t.line} flex items-center gap-1.5`}><Wand2 className="w-3.5 h-3.5" />{busy ? 'Generuję opisy…' : 'Odśwież opisy AI'}</button>
          )}
        </div>
      </div>

      {['FANTASY', 'CYBERPUNK'].map((group) => {
        const rewards = REWARDS_CATALOG.filter((r) => r.motyw === group && matches(r));
        if (!rewards.length) return null;
        return (
          <div key={group} className="space-y-4">
            <div className={`flex items-center gap-3 border-b pb-2 ${pageLine}`}>
              {group === 'FANTASY'
                ? <Sword className={`w-6 h-6 ${t.pageDark ? 'text-rose-400' : 'text-rose-700'}`} />
                : <Rocket className={`w-6 h-6 ${t.pageDark ? 'text-cyan-400' : 'text-cyan-700'}`} />}
              <h3 className="text-xl font-bold uppercase tracking-wider">Kolekcja {group === 'FANTASY' ? 'Średniowiecze / Fantasy' : 'Cyberpunk'}</h3>
            </div>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
              {rewards.map((reward) => {
                const isOwned = ownedIds.includes(reward.id_nagrody);
                const equipped = isOwned && isEquipped(reward, member, guild);
                const canAfford = gold >= reward.koszt;
                const need = reward.wymaga ? ACHIEVEMENTS.find((a) => a.id === reward.wymaga) : null;
                const locked = !isOwned && !!need && !unlocked.includes(need.id);
                return (
                  <div key={reward.id_nagrody} className={`border shadow-sm rounded-xl p-4 flex flex-col gap-3 ${t.card}`}>
                    <RewardPreview reward={reward} t={t} userName={userName} />
                    <div className="flex justify-between items-center text-[11px] font-semibold">
                      <span className={`px-2 py-0.5 rounded ${t.chip} ${reward.cel === 'GILDIA' ? (t.dark ? 'text-amber-300' : 'text-amber-900') : ''}`}>{reward.kategoria}</span>
                      <span className="flex items-center gap-1 tabular-nums"><Coins className={`w-3.5 h-3.5 ${t.gold}`} /> {reward.koszt}</span>
                    </div>
                    <div className="flex-1">
                      <h3 className="font-bold text-sm leading-snug">{reward.nazwa}</h3>
                      <p className={`text-xs mt-1 leading-relaxed ${t.muted}`}>{opisy[reward.id_nagrody] || reward.opis}</p>
                      {need && <p className={`text-[11px] font-semibold mt-2 flex items-center gap-1 ${locked ? (t.dark ? 'text-amber-300' : 'text-amber-900') : t.muted}`}><Star className="w-3 h-3" /> {locked ? 'Wymaga osiągnięcia' : 'Osiągnięcie zdobyte'}: {need.nazwa}</p>}
                    </div>
                    <button onClick={() => onBuy(reward)} disabled={equipped || locked || (!isOwned && !canAfford)}
                      className={`w-full py-2 text-xs ${BTN} ${equipped || locked ? `border ${t.line}` : isOwned || canAfford ? t.btn : `border ${t.line}`}`}>
                      {equipped ? '✓ Założone' : isOwned ? 'Załóż' : locked ? 'Zablokowane' : canAfford ? 'Kup i aktywuj' : 'Za mało złota'}
                    </button>
                  </div>
                );
              })}
            </div>
          </div>
        );
      })}
    </div>
  );
}

function ProfileTab({ t, themeKey, user, member, guild, stats, onClassSave }) {
  const parts = (member?.klasa_postaci || '').split(' | ');
  const [fantasy, setFantasy] = useState(parts[0] || FANTASY_CLASSES[0]);
  const [cyber, setCyber] = useState(parts[1] || CYBERPUNK_CLASSES[0]);
  const [saving, setSaving] = useState(false);
  useEffect(() => { setFantasy(parts[0] || FANTASY_CLASSES[0]); setCyber(parts[1] || CYBERPUNK_CLASSES[0]); }, [member?.klasa_postaci]);
  const dirty = member && `${fantasy} | ${cyber}` !== member.klasa_postaci;
  const unlocked = unlockedIds(stats);

  const save = async () => { setSaving(true); await onClassSave(fantasy, cyber); setSaving(false); };

  return (
    <div className="max-w-3xl mx-auto space-y-6">
      <div className={`border shadow-sm rounded-lg p-6 space-y-5 ${t.card}`}>
        <div className="flex items-center gap-4">
          <div className={`w-16 h-16 rounded-full flex items-center justify-center border ${t.line} ${t.chip} ${member?.ramka_profilu || ''}`}>
            <AvatarIcon name={member?.avatar_ikona} size="w-8 h-8" dark={t.dark} />
          </div>
          <div>
            <h2 className={`text-xl font-bold ${nickClass(member?.kolor_nicku, t.dark).replace('font-medium', '')}`}>{user.nazwa_uzytkownika}</h2>
            {member?.tytul_kosmetyczny && <div className={`text-xs italic ${t.muted}`}>« {member.tytul_kosmetyczny} »</div>}
            <div className={`text-xs ${t.muted}`}>{user.email}</div>
          </div>
        </div>

        {member && (
          <div className={`space-y-3 pt-4 border-t text-sm ${t.line}`}>
            {[['Gildia:', guild?.nazwa], ['Ranga:', member.rola], ['Aktywna klasa:', getCurrentClass(member.klasa_postaci, themeKey)]].map(([label, value]) => (
              <div key={label} className="flex justify-between">
                <span className={t.muted}>{label}</span>
                <span className="font-semibold">{value}</span>
              </div>
            ))}
            <div className="pt-2">
              <div className="flex justify-between text-xs mb-1"><span>Poziom {getLevel(member.punkty_xp)}</span><span>{member.punkty_xp} XP</span></div>
              <Bar t={t} pct={getProgress(member.punkty_xp)} label="Postęp poziomu" />
            </div>
          </div>
        )}
      </div>

      {member && (
        <div className={`border shadow-sm rounded-lg p-6 space-y-4 ${t.card}`}>
          <div>
            <h3 className="font-bold">Zmiana klasy</h3>
            <p className={`text-xs mt-0.5 ${t.muted}`}>Klasa jest wspólna dla wszystkich Twoich gildii. Którą z nich widać, zależy od klimatu zadania, na którym pracujesz.</p>
          </div>
          <div className="grid sm:grid-cols-2 gap-3">
            <div>
              <label htmlFor="class-fantasy" className="text-xs block mb-1">Klasa fantasy</label>
              <select id="class-fantasy" value={fantasy} onChange={(e) => setFantasy(e.target.value)} className={`${INPUT} ${t.field}`}>{FANTASY_CLASSES.map((c) => <option key={c} value={c}>{c}</option>)}</select>
            </div>
            <div>
              <label htmlFor="class-cyber" className="text-xs block mb-1">Klasa cyberpunk</label>
              <select id="class-cyber" value={cyber} onChange={(e) => setCyber(e.target.value)} className={`${INPUT} ${t.field}`}>{CYBERPUNK_CLASSES.map((c) => <option key={c} value={c}>{c}</option>)}</select>
            </div>
          </div>
          <button onClick={save} disabled={!dirty || saving} className={`px-4 py-2 text-sm ${BTN} ${t.btn}`}>{saving ? 'Zapisuję…' : 'Zapisz klasę'}</button>
        </div>
      )}

      {member && (
        <div className={`border shadow-sm rounded-lg p-6 space-y-4 ${t.card}`}>
          <div className="flex items-baseline justify-between">
            <h3 className="font-bold">Osiągnięcia</h3>
            <span className={`text-xs tabular-nums ${t.muted}`}>{unlocked.length}/{ACHIEVEMENTS.length}</span>
          </div>
          <ul className="grid sm:grid-cols-2 gap-3">
            {ACHIEVEMENTS.map((a) => {
              const val = achievementValue(a, stats);
              const got = val >= a.prog;
              return (
                <li key={a.id} className={`rounded-lg border p-3 space-y-1.5 ${t.inset} ${got ? '' : 'opacity-90'}`}>
                  <div className="flex items-center justify-between gap-2 text-sm">
                    <span className="font-semibold">{a.nazwa}</span>
                    {got ? <span className={`text-[11px] font-bold px-1.5 py-0.5 rounded flex items-center gap-1 ${t.chip}`}><Check className="w-3 h-3" /> Zdobyty</span>
                         : <span className={`text-xs tabular-nums ${t.muted}`}>{val}/{a.prog}</span>}
                  </div>
                  <p className={`text-xs ${t.muted}`}>{a.opis}</p>
                  <Bar t={t} h="h-1.5" pct={(val / a.prog) * 100} />
                </li>
              );
            })}
          </ul>
          <p className={`text-xs ${t.muted}`}>Niektóre osiągnięcia odblokowują tytuły i ramki w sklepie, których nie da się kupić inaczej.</p>
        </div>
      )}
    </div>
  );
}

function App() {
  const [data, setData] = useState(EMPTY_DATA);
  const [currentUserId, setCurrentUserId] = useState(null);
  const [currentGuildId, setCurrentGuildId] = useState(null);
  const [activeTab, setActiveTab] = useState('home');
  const [globalTheme, setGlobalTheme] = useState('DEFAULT');
  const [notifications, setNotifications] = useState([]);
  const [isNewTaskOpen, setIsNewTaskOpen] = useState(false);
  const [editingTask, setEditingTask] = useState(null);
  const [openTaskId, setOpenTaskId] = useState(null);
  const [deletingTask, setDeletingTask] = useState(null);
  const [aiDesc, setAiDesc] = useState({});
  const prevUnlocked = useRef(null);
  const [chosenClass, setChosenClass] = useState(DEFAULT_CLASS);
  const notifId = useRef(0);

  const notify = (title, message, variant = 'info') => {
    const id = ++notifId.current;
    setNotifications((prev) => [{ id, title, message, variant }, ...prev.slice(0, 2)]);
    setTimeout(() => setNotifications((prev) => prev.filter((n) => n.id !== id)), 4000);
  };

  const resetSession = () => {
    setCurrentUserId(null); setCurrentGuildId(null); setData(EMPTY_DATA);
    setGlobalTheme('DEFAULT'); setActiveTab('home');
    setOpenTaskId(null); setIsNewTaskOpen(false); setEditingTask(null); setDeletingTask(null); setAiDesc({}); prevUnlocked.current = null;
  };

  const apiCall = async (payload, errorTitle = 'Błąd') => {
    try {
      const res = await fetch('', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
      const json = await res.json();
      if (!json?.success) {
        if (json?.code === 'AUTH' && currentUserId) resetSession();
        notify(errorTitle, json?.error || 'Operacja nie powiodła się.', 'error');
      }
      return json;
    } catch (err) {
      console.error(err);
      notify('Błąd sieci', 'Nie udało się połączyć z serwerem.', 'error');
      return null;
    }
  };

  const fetchData = async () => {
    const res = await apiCall({ action: 'fetch_data' });
    if (!res?.success) return null;
    const normalized = normalizeData(res.data);
    setData(normalized);
    return normalized;
  };

  const usersById = useMemo(() => new Map(data.uzytkownicy.map((u) => [u.id_uzytkownika, u])), [data.uzytkownicy]);
  const taskById = useMemo(() => new Map(data.zadania.map((z) => [z.id_zadania, z])), [data.zadania]);
  const currentUser = usersById.get(currentUserId);
  const currentGuild = useMemo(() => data.gildie.find((g) => g.id_gildii === currentGuildId), [data.gildie, currentGuildId]);
  const myGuildIds = useMemo(() => new Set(data.czlonkowie_gildii.filter((m) => m.id_uzytkownika === currentUserId).map((m) => m.id_gildii)), [data.czlonkowie_gildii, currentUserId]);
  const guildMembers = useMemo(() =>
    data.czlonkowie_gildii.filter((m) => m.id_gildii === currentGuildId).map((m) => ({ ...m, user: usersById.get(m.id_uzytkownika) })),
    [data.czlonkowie_gildii, currentGuildId, usersById]);
  const membersById = useMemo(() => new Map(guildMembers.map((m) => [m.id_czlonka, m])), [guildMembers]);
  const currentMember = useMemo(() => guildMembers.find((m) => m.id_uzytkownika === currentUserId), [guildMembers, currentUserId]);
  const isGameMaster = currentMember?.rola === 'MISTRZ_GRY';

  const guildTasks = useMemo(() => data.zadania.filter((task) => task.id_gildii === currentGuildId), [data.zadania, currentGuildId]);
  const tasksByStatus = useMemo(() => {
    const groups = Object.fromEntries(STATUS_COLUMNS.map((c) => [c.id, []]));
    guildTasks.forEach((task) => { if (!task.zarchiwizowane) groups[task.status]?.push(task); });
    Object.values(groups).forEach((list) => list.sort(byUrgency));
    return groups;
  }, [guildTasks]);
  const archivedTasks = useMemo(
    () => guildTasks.filter((task) => task.zarchiwizowane).sort((a, b) => String(b.data_archiwizacji).localeCompare(String(a.data_archiwizacji))),
    [guildTasks]);

  const assignsByTask = useMemo(() => {
    const map = new Map();
    data.przypisanie_zadan.forEach((a) => { if (!map.has(a.id_zadania)) map.set(a.id_zadania, []); map.get(a.id_zadania).push(a); });
    return map;
  }, [data.przypisanie_zadan]);

  const commentsByTask = useMemo(() => {
    const map = new Map();
    data.komentarze.forEach((c) => { if (!map.has(c.id_zadania)) map.set(c.id_zadania, []); map.get(c.id_zadania).push(c); });
    return map;
  }, [data.komentarze]);
  const commentCounts = useMemo(() => new Map([...commentsByTask].map(([id, list]) => [id, list.length])), [commentsByTask]);
  const myStats = (currentMember && data.statystyki?.[currentMember.id_czlonka]) || {};
  const unlocked = unlockedIds(myStats);
  const alerts = useMemo(() => guildTasks
    .filter((task) => !task.zarchiwizowane && task.status !== 'ZAKONCZONE' && task.termin)
    .map((task) => ({ task, info: deadlineInfo(task.termin) }))
    .filter(({ info }) => info && info.d <= 2)
    .sort((a, b) => a.info.d - b.info.d), [guildTasks]);
  const openTask = openTaskId ? taskById.get(openTaskId) : null;

  const myOpen = useMemo(() => {
    if (!currentMember) return [];
    return data.przypisanie_zadan
      .filter((a) => a.id_czlonka === currentMember.id_czlonka && a.status_zad !== 'ZAKONCZONE')
      .map((assign) => ({ assign, task: taskById.get(assign.id_zadania) }))
      .filter(({ task }) => task && task.id_gildii === currentGuildId && task.status !== 'ZAKONCZONE');
  }, [data.przypisanie_zadan, currentMember, taskById, currentGuildId]);
  const homeStats = useMemo(() => ({
    inProgress: guildTasks.filter((task) => task.status === 'W_TRAKCIE').length,
    toVerify: guildTasks.filter((task) => task.status === 'DO_WERYFIKACJI').length,
    done: guildTasks.filter((task) => task.status === 'ZAKONCZONE').length
  }), [guildTasks]);
  const toVerify = useMemo(() => guildTasks.filter((task) => task.status === 'DO_WERYFIKACJI'), [guildTasks]);
  const ranking = useMemo(() => [...guildMembers].sort((a, b) => b.punkty_xp - a.punkty_xp).slice(0, 5), [guildMembers]);

  const purchasedRewardIds = useMemo(() => {
    try { return JSON.parse(currentMember?.zakupione_nagrody || '[]') || []; } catch (e) { return []; }
  }, [currentMember]);

  const theme = useMemo(() => buildTheme(globalTheme, resolveBgKey(currentGuild?.tlo_szablonu)), [globalTheme, currentGuild]);

  const handleAuth = async (mode, form) => {
    const isLogin = mode === 'login';
    const res = await apiCall(
      isLogin ? { action: 'login', identifier: form.email, password: form.password }
              : { action: 'register', username: form.username, email: form.email, password: form.password },
      isLogin ? 'Błąd logowania' : 'Błąd'
    );
    if (!res?.success) return;

    if (!isLogin) setChosenClass(`${form.classFantasy} | ${form.classSciFi}`);
    const fresh = await fetchData();
    if (!fresh) return;
    const member = fresh.czlonkowie_gildii.find((m) => m.id_uzytkownika === res.id_uzytkownika);
    setCurrentUserId(res.id_uzytkownika);
    setCurrentGuildId(member ? member.id_gildii : null);
    setActiveTab('home');
    if (isLogin) notify('Zalogowano', `Witaj ${fresh.uzytkownicy.find((u) => u.id_uzytkownika === res.id_uzytkownika)?.nazwa_uzytkownika || ''}!`, 'success');
    else notify('Konto utworzone', 'Stwórz własną gildię lub dołącz do istniejącej.', 'success');
  };

  const handleLogout = async () => { await apiCall({ action: 'logout' }); resetSession(); };

  const act = async (payload, toast, after, errorTitle) => {
    const res = await apiCall(payload, errorTitle);
    if (res?.success) {
      await fetchData();
      after?.(res);
      if (toast) { const [title, msg] = typeof toast === 'function' ? toast(res) : toast; notify(title, msg, 'success'); }
    }
    return res;
  };
  const taskPayload = (f) => ({
    tytul: f.title.trim(), opis: f.basic.trim(), xp: Number(f.xp) || 0, gold: Number(f.gold) || 0,
    termin: f.termin || null, priorytet: f.priorytet, assignments: f.assignments.filter((a) => a.id_czlonka)
  });
  const deny = (title, msg) => notify(title, msg, 'error');

  const handleSubtaskStatusChange = (id_czlonka, id_zadania, status_zad) =>
    !isGameMaster && currentMember?.id_czlonka !== id_czlonka
      ? deny('Brak uprawnień', 'Możesz zmieniać tylko swoje obowiązki.')
      : act({ action: 'update_subtask', id_czlonka, id_zadania, status_zad });

  const handleMainTaskStatusChange = (id_zadania, newStatus) => {
    const task = taskById.get(id_zadania);
    if (!task || task.status === newStatus) return;
    if (task.status === 'ZAKONCZONE') return deny('Zadanie zamknięte', 'Zakończone zadanie można jedynie przenieść do archiwum.');
    if (newStatus !== 'ZAKONCZONE') return act({ action: 'update_task_status', id_zadania, status: newStatus });
    if (!isGameMaster) return deny('Brak uprawnień', 'Tylko Mistrz Gry zatwierdza misję.');
    return act({ action: 'complete_task', id_zadania }, (res) => ['Misja ukończona!',
      res.bonus ? `Złoto i XP rozdane, z premią +${ON_TIME_BONUS_PERCENT}% za dotrzymany termin.` : 'Złoto i XP zostały rozdane do bazy danych.']);
  };

  const handleArchive = (id_zadania) => act({ action: 'archive_task', id_zadania }, ['Zarchiwizowano', 'Zadanie trafiło do archiwum.']);
  const handleArchiveAll = () => act({ action: 'archive_completed', id_gildii: currentGuildId }, (res) => ['Zarchiwizowano', `Przeniesiono do archiwum: ${res.liczba}.`]);

  const handleDeleteTask = async () => {
    const { id_zadania } = deletingTask;
    setDeletingTask(null);
    await act({ action: 'delete_task', id_zadania }, ['Usunięto zadanie', 'Zadanie zniknęło z tablicy.'], () => openTaskId === id_zadania && setOpenTaskId(null), 'Usuwanie zadania');
  };

  const handleRefreshDescriptions = async () => {
    const res = await apiCall({ action: 'refresh_descriptions', id_gildii: currentGuildId }, 'Opisy AI');
    if (!res?.success) return;
    setAiDesc(res.opisy || {});
    if (res.blad) deny('Opisy AI', `Zapisano ${res.zapisano} z ${res.razem}. Powód: ${res.blad}.`);
    else notify('Opisy odświeżone', `Model napisał nowe opisy (${res.zapisano}).`, 'success');
  };

  const handleGenerateStory = (payload) => apiCall({ action: 'generate_story', id_gildii: currentGuildId, ...payload }, 'Generator fabuły');

  const handleCreateTask = (form) => act(
    { action: 'create_task', id_gildii: currentGuildId, opis_ai: form.ai.trim(), theme: form.theme, ...taskPayload(form) },
    ['Dodano zadanie', 'Zapisano w bazie i na tablicy Kanban.'],
    () => { setGlobalTheme(form.theme); setIsNewTaskOpen(false); setActiveTab('kanban'); });

  const handleEditTaskSubmit = (form) => act(
    { action: 'edit_task', id_zadania: editingTask.id_zadania, ...taskPayload(form) },
    ['Zaktualizowano', 'Zadanie zostało pomyślnie edytowane.'], () => setEditingTask(null));

  const handleAddComment = async (id_zadania, tresc) => !!(await act({ action: 'add_comment', id_zadania, tresc }, null, null, 'Komentarz'))?.success;
  const handleDeleteComment = (id_komentarza) => act({ action: 'delete_comment', id_komentarza }, null, null, 'Komentarz');
  const handleClassSave = (klasa_fantasy, klasa_cyber) => act({ action: 'update_class', klasa_fantasy, klasa_cyber },
    ['Klasa zmieniona', 'Nowa klasa obowiązuje we wszystkich Twoich gildiach.'], () => setChosenClass(`${klasa_fantasy} | ${klasa_cyber}`), 'Zmiana klasy');

  const handleCreateGuild = (nazwa, opis) => act({ action: 'create_guild', nazwa, opis, klasa_postaci: chosenClass },
    ['Utworzono gildię', 'Zostałeś z sukcesem wpisany do bazy jako lider.'], (res) => setCurrentGuildId(res.id_gildii));
  const handleJoinGuild = (id_gildii) => act({ action: 'join_guild', id_gildii, klasa_postaci: chosenClass },
    ['Dołączono', 'Jesteś w gildii.'], () => setCurrentGuildId(id_gildii));
  const handleLeaveGuild = (id_gildii) => {
    const member = data.czlonkowie_gildii.find((m) => m.id_gildii === id_gildii && m.id_uzytkownika === currentUserId);
    return member && act({ action: 'remove_member', id_czlonka: member.id_czlonka },
      ['Opuściłeś gildię', 'Twoje członkostwo zostało usunięte z bazy.'], () => setCurrentGuildId(null));
  };
  const handleRoleChange = (id_czlonka, rola) => act({ action: 'update_role', id_czlonka, rola });
  const handleRemoveMember = (id_czlonka) => act({ action: 'remove_member', id_czlonka });

  const handleBuyOrEquipReward = (reward) => {
    if (!currentMember) return deny('Brak gildii', 'Dołącz do gildii.');
    const isOwned = purchasedRewardIds.includes(reward.id_nagrody);
    if (!isOwned && Number(currentMember.wirtualna_waluta) < reward.koszt) return deny('Brak złota', 'Nie masz wystarczającej ilości złota.');
    return act({ action: 'buy_reward', id_gildii: currentGuildId, id_nagrody: reward.id_nagrody },
      [isOwned ? 'Założono / Aktywowano!' : 'Kupiono i aktywowano!', reward.nazwa]);
  };

  const unlockedKey = unlocked.join(',');
  useEffect(() => {
    if (!currentMember) { prevUnlocked.current = null; return; }
    const prev = prevUnlocked.current;
    if (prev && prev.m === currentMember.id_czlonka) {
      unlocked.filter((id) => !prev.list.includes(id)).forEach((id) => {
        notify('Nowe osiągnięcie!', ACHIEVEMENTS.find((a) => a.id === id)?.nazwa || id, 'success');
      });
    }
    prevUnlocked.current = { m: currentMember.id_czlonka, list: unlocked };
  }, [unlockedKey, currentMember?.id_czlonka]);

  useEffect(() => {
    if (!currentUserId) return;
    let stale = false;
    apiCall({ action: 'descriptions' }).then((res) => { if (!stale && res?.success) setAiDesc(res.opisy || {}); });
    return () => { stale = true; };
  }, [currentUserId]);

  if (!currentUserId) {
    return (
      <>
        <Toasts items={notifications} />
        <AuthScreen t={theme} onSubmit={handleAuth} />
      </>
    );
  }

  return (
    <div className={`min-h-screen transition-colors duration-300 ${theme.appBg}`}>
      <Toasts items={notifications} />

      <Header t={theme} tab={activeTab} setTab={setActiveTab} guild={currentGuild} member={currentMember} user={currentUser} onLogout={handleLogout} />

      <main className="max-w-7xl mx-auto px-6 py-8">
        {!currentGuildId && activeTab !== 'guild' && activeTab !== 'home' && (
          <div className={`border shadow-sm rounded-xl p-8 text-center mb-8 ${theme.card}`}>
            <Users className="w-12 h-12 mx-auto mb-3 opacity-70" />
            <h2 className="text-xl font-bold mb-2">Nie należysz do żadnej Gildii</h2>
            <p className={`text-sm mb-5 ${theme.muted}`}>Dołącz do istniejącej gildii lub stwórz własną w zakładce Gildie i Zespół.</p>
            <button onClick={() => setActiveTab('guild')} className={`px-5 py-2 text-sm ${BTN} ${theme.btn}`}>Przejdź do Gildii</button>
          </div>
        )}

        {activeTab === 'home' && (
          <HomeTab t={theme} themeKey={theme.logoType} user={currentUser} member={currentMember} guild={currentGuild} isGM={isGameMaster}
            stats={homeStats} myOpen={myOpen} ranking={ranking} toVerify={toVerify} alerts={alerts} myStats={myStats}
            onGo={setActiveTab} onNewTask={() => setIsNewTaskOpen(true)} onOpenTask={setOpenTaskId} />
        )}

        {activeTab === 'kanban' && currentGuildId && (
          <KanbanBoard t={theme} guild={currentGuild} tasksByStatus={tasksByStatus} archived={archivedTasks} assignsByTask={assignsByTask}
            membersById={membersById} me={currentMember} isGM={isGameMaster} commentCounts={commentCounts} onOpen={setOpenTaskId}
            onNewTask={() => setIsNewTaskOpen(true)} onMove={handleMainTaskStatusChange} onEdit={setEditingTask} onDelete={setDeletingTask}
            onSubtask={handleSubtaskStatusChange} onPickTheme={setGlobalTheme}
            onArchive={handleArchive} onArchiveAll={handleArchiveAll} />
        )}

        {activeTab === 'guild' && (
          <GuildTab t={theme} themeKey={theme.logoType} guilds={data.gildie} myGuildIds={myGuildIds}
            currentGuildId={currentGuildId} currentGuild={currentGuild} guildMembers={guildMembers} me={currentMember} isGM={isGameMaster}
            onEnter={setCurrentGuildId} onJoin={handleJoinGuild} onLeave={handleLeaveGuild} onCreate={handleCreateGuild}
            onRoleChange={handleRoleChange} onRemove={handleRemoveMember} />
        )}

        {activeTab === 'rewards' && (
          <ShopTab t={theme} member={currentMember} guild={currentGuild} userName={currentUser?.nazwa_uzytkownika} isGM={isGameMaster}
            ownedIds={purchasedRewardIds} unlocked={unlocked} opisy={aiDesc} onRefresh={handleRefreshDescriptions} onBuy={handleBuyOrEquipReward} pageLine={theme.pageLine} />
        )}

        {activeTab === 'profile' && currentUser && (
          <ProfileTab t={theme} themeKey={theme.logoType} user={currentUser} member={currentMember} guild={currentGuild} stats={myStats} onClassSave={handleClassSave} />
        )}
      </main>

      {isNewTaskOpen && (
        <NewTaskModal t={theme} members={guildMembers} onClose={() => setIsNewTaskOpen(false)}
          onSubmit={handleCreateTask} onThemeChange={setGlobalTheme} onGenerate={handleGenerateStory} />
      )}

      {deletingTask && (
        <Modal title="Usunąć zadanie?" onClose={() => setDeletingTask(null)} t={theme}>
          <p className="text-sm leading-relaxed">Zadanie <strong>{deletingTask.tytul}</strong> zostanie usunięte razem z przypisaniami i komentarzami. Tej operacji nie da się cofnąć{deletingTask.status === 'ZAKONCZONE' ? ', a przyznane już XP i złoto zostają członkom' : ''}.</p>
          <div className="flex justify-end gap-2">
            <button onClick={() => setDeletingTask(null)} className={`px-4 py-2 text-sm border ${BTN} ${theme.line}`}>Anuluj</button>
            <button onClick={handleDeleteTask} className={`px-4 py-2 text-sm border ${BTN} ${theme.danger}`}>Usuń zadanie</button>
          </div>
        </Modal>
      )}

      {openTask && (
        <TaskDetailModal t={theme} task={openTask} assigns={assignsByTask.get(openTask.id_zadania) || []} membersById={membersById}
          comments={commentsByTask.get(openTask.id_zadania) || []} me={currentMember} isGM={isGameMaster}
          onClose={() => setOpenTaskId(null)} onAdd={handleAddComment} onDelete={handleDeleteComment} />
      )}

      {editingTask && (
        <EditTaskModal t={theme} task={editingTask} members={guildMembers}
          initialAssignments={(assignsByTask.get(editingTask.id_zadania) || []).map((a) => ({ ...a }))}
          onClose={() => setEditingTask(null)} onSubmit={handleEditTaskSubmit} />
      )}
    </div>
  );
}

function Toasts({ items }) {
  return (
    <div className="fixed bottom-5 right-5 z-[60] flex flex-col gap-2 max-w-sm" role="status" aria-live="polite">
      {items.map((n) => (
        <div key={n.id} className="p-4 bg-white text-gray-900 border border-gray-300 rounded-lg shadow-lg flex items-start gap-3 text-sm">
          {n.variant === 'error' ? <AlertCircle className="w-5 h-5 text-red-600 shrink-0" /> : <Check className="w-5 h-5 text-green-700 shrink-0" />}
          <div>
            <div className="font-semibold">{n.title}</div>
            <div className="text-gray-700 text-xs mt-0.5">{n.message}</div>
          </div>
        </div>
      ))}
    </div>
  );
}

ReactDOM.createRoot(document.getElementById('root')).render(React.createElement(App));
