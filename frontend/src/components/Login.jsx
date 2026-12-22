import BrandMark from './BrandMark';
import { getBrand } from '../config/branding';
import React, { useEffect, useRef, useState } from 'react';
import { Lock, User, Eye, EyeOff, Terminal, X, AlertCircle, Smartphone } from 'lucide-react';
import { useLanguage } from '../contexts/LanguageContext';

const API_URL = '/api.php';

const Login = ({ onLogin }) => {
    const { t } = useLanguage();
    const [username, setUsername] = useState('');
    const [password, setPassword] = useState('');
    const [showPassword, setShowPassword] = useState(false);
    // Sent to the backend, which turns the session cookie from a
    // browser-session cookie into a 30-day one when checked.
    const [rememberMe, setRememberMe] = useState(false);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(false);
    const [showRecoveryModal, setShowRecoveryModal] = useState(false);
    // Two-factor login: the backend answers code 'totp_required' for accounts
    // with TOTP on; the same login is then repeated with totp_code while
    // username/password stay in state. 'totp_invalid' flags the code field.
    const [totpRequired, setTotpRequired] = useState(false);
    const [totpCode, setTotpCode] = useState('');
    const [totpError, setTotpError] = useState('');
    const totpRef = useRef(null);
    // Live "Tracker online" footer: 'checking' | 'online' | 'offline'.
    const [status, setStatus] = useState('checking');
    const [version, setVersion] = useState('');
    const usernameRef = useRef(null);
    const passwordRef = useRef(null);

    useEffect(() => {
        if (totpRequired) totpRef.current?.focus();
    }, [totpRequired]);

    useEffect(() => {
        const syncAutofill = () => {
            const domUsername = usernameRef.current?.value || '';
            const domPassword = passwordRef.current?.value || '';

            if (domUsername) {
                setUsername(domUsername);
            }
            if (domPassword) {
                setPassword(domPassword);
            }
        };

        const t1 = setTimeout(syncAutofill, 80);
        const t2 = setTimeout(syncAutofill, 400);
        return () => {
            clearTimeout(t1);
            clearTimeout(t2);
        };
    }, []);

    // Liveness probe: a cheap public action that answers with the running
    // version. Re-checked on a slow interval so the indicator stays live
    // without any other re-render pressure.
    useEffect(() => {
        let alive = true;
        const ping = async () => {
            try {
                const res = await fetch(`${API_URL}?action=ping`);
                const data = await res.json();
                if (!alive) return;
                setStatus(data?.status === 'success' ? 'online' : 'offline');
                if (typeof data?.version === 'string' && data.version) {
                    setVersion(data.version);
                }
            } catch {
                if (alive) setStatus('offline');
            }
        };
        ping();
        const iv = setInterval(ping, 60000);
        return () => { alive = false; clearInterval(iv); };
    }, []);

    const handleSubmit = async (e) => {
        e.preventDefault();
        setError('');
        setLoading(true);

        if (!username || !password) {
            setError(t('login.emptyFields'));
            setLoading(false);
            return;
        }

        if (totpRequired && !totpCode.trim()) {
            setTotpError(t('security.totpCodeRequired'));
            setLoading(false);
            return;
        }

        try {
            const res = await fetch(`${API_URL}?action=login`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(totpRequired
                    ? { username, password, totp_code: totpCode.trim(), remember: rememberMe }
                    : { username, password, remember: rememberMe })
            });
            const data = await res.json();

            if (data.status === 'success') {
                // Save CSRF token to localStorage if provided
                if (data.data.csrf_token) {
                    localStorage.setItem('orbitra_csrf_token', data.data.csrf_token);
                }
                onLogin(data.data);
            } else if (data.code === 'totp_required') {
                // The account has TOTP enabled: reveal the one-time-code field
                // (autofocused) and let the user resubmit with the code.
                setTotpRequired(true);
                setTotpError('');
            } else if (data.code === 'totp_invalid') {
                setTotpError(t('security.totpBadCode'));
            } else {
                // Known codes map through t(); anything else falls through
                // verbatim so unmigrated backend prose keeps rendering as-is.
                setError(data.code === 'invalid_credentials'
                    ? t('login.invalidStatus')
                    : (data.message || t('login.invalidStatus')));
            }
        } catch (err) {
            setError((err?.message ? String(err.message) : t('common.networkError')));
        } finally {
            setLoading(false);
        }
    };

    const statusMeta = {
        checking: { color: 'var(--color-text-muted)', label: t('login.trackerChecking') },
        online: { color: 'var(--color-success)', label: t('login.trackerOnline'), pulse: true },
        offline: { color: 'var(--color-danger)', label: t('login.trackerOffline') },
    }[status];

    return (
        <div className="min-h-screen bg-[var(--color-bg-main)] flex items-stretch">
            {/* Scoped styles: the diagram pip glow and the status-dot pulse
                are login-only; reduced motion flattens both. */}
            <style>{`
                @keyframes ob-login-pulse {
                    0%, 100% { box-shadow: 0 0 0 0 color-mix(in srgb, var(--color-success) 45%, transparent); }
                    50% { box-shadow: 0 0 0 5px transparent; }
                }
                .ob-login-dot-pulse { animation: ob-login-pulse 2.4s ease-in-out infinite; }
                @media (prefers-reduced-motion: reduce) {
                    .ob-login-dot-pulse { animation: none; }
                }
            `}</style>

            {/* Sign-in form */}
            <div className="flex-1 flex items-center justify-center p-4">
                <div className="w-full max-w-md">
                    {/* Logo */}
                    <div className="text-center mb-8">
                        <h1 className="text-3xl font-bold text-[var(--color-text-primary)] flex justify-center items-center">
                            <BrandMark />
                        </h1>
                        <p className="text-[var(--color-text-secondary)] mt-2">{getBrand().tagline || t('login.subtitle')}</p>
                    </div>

                    {/* Login Form */}
                    <div className="bg-[var(--color-bg-card)] border border-[var(--color-border)] rounded-xl shadow-2xl p-8">
                        <h2 className="text-xl font-semibold text-[var(--color-text-primary)] mb-6 text-center">
                            {t('login.title')}
                        </h2>

                        {error && (
                            <div className="bg-[var(--color-danger-bg)] border border-[var(--color-danger-border)] text-[var(--color-danger)] px-4 py-3 rounded-lg mb-4 text-sm flex items-center gap-2">
                                <AlertCircle size={16} />
                                <span role="alert">{error}</span>
                            </div>
                        )}

                        <form onSubmit={handleSubmit}>
                            <div className="space-y-4">
                                {/* Username */}
                                <div>
                                    <label htmlFor="username" className="block text-sm font-medium text-[var(--color-text-primary)] mb-1">
                                        {t('login.usernameLabel')}
                                    </label>
                                    <div className="relative">
                                        <User className="absolute left-3 top-2.5 h-5 w-5 text-[var(--color-text-muted)] pointer-events-none" />
                                        <input
                                            ref={usernameRef}
                                            type="text"
                                            name="username"
                                            id="username"
                                            autoComplete="username"
                                            autoCapitalize="none"
                                            autoCorrect="off"
                                            spellCheck={false}
                                            value={username}
                                            onChange={(e) => setUsername(e.target.value)}
                                            className="w-full !pl-10 pr-4 py-2.5 border border-[var(--color-border)] rounded-lg transition-all placeholder:text-[var(--color-text-muted)] focus:ring-2 focus:ring-[var(--color-primary)] focus:border-transparent"
                                            placeholder={t('login.usernamePlaceholder')}
                                        />
                                    </div>
                                </div>

                                {/* Password */}
                                <div>
                                    <label htmlFor="password" className="block text-sm font-medium text-[var(--color-text-primary)] mb-1">
                                        {t('login.passwordLabel')}
                                    </label>
                                    <div className="relative">
                                        <Lock className="absolute left-3 top-2.5 h-5 w-5 text-[var(--color-text-muted)] pointer-events-none" />
                                        <input
                                            ref={passwordRef}
                                            type={showPassword ? 'text' : 'password'}
                                            name="password"
                                            id="password"
                                            autoComplete="current-password"
                                            autoCapitalize="none"
                                            autoCorrect="off"
                                            spellCheck={false}
                                            value={password}
                                            onChange={(e) => setPassword(e.target.value)}
                                            className="w-full !pl-10 !pr-10 py-2.5 border border-[var(--color-border)] rounded-lg transition-all placeholder:text-[var(--color-text-muted)] focus:ring-2 focus:ring-[var(--color-primary)] focus:border-transparent"
                                            placeholder={t('login.passwordPlaceholder')}
                                        />
                                        <button
                                            type="button"
                                            onClick={() => setShowPassword(!showPassword)}
                                            aria-label={showPassword ? t('login.hidePassword', 'Hide password') : t('login.showPassword', 'Show password')}
                                            aria-pressed={showPassword}
                                            className="absolute right-3 top-1/2 -translate-y-1/2 text-[var(--color-text-muted)] hover:text-[var(--color-text-primary)] rounded-sm focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]"
                                        >
                                            {showPassword ? <EyeOff className="h-5 w-5" /> : <Eye className="h-5 w-5" />}
                                        </button>
                                    </div>
                                </div>

                                {/* One-time code — appears only after the
                                    backend answers code 'totp_required'. */}
                                {totpRequired && (
                                    <div>
                                        <label htmlFor="totp_code" className="block text-sm font-medium text-[var(--color-text-primary)] mb-1">
                                            {t('security.totpCodeLabel')}
                                        </label>
                                        <div className="relative">
                                            <Smartphone className="absolute left-3 top-2.5 h-5 w-5 text-[var(--color-text-muted)] pointer-events-none" />
                                            <input
                                                ref={totpRef}
                                                type="text"
                                                name="totp_code"
                                                id="totp_code"
                                                inputMode="numeric"
                                                autoComplete="one-time-code"
                                                autoCapitalize="none"
                                                autoCorrect="off"
                                                spellCheck={false}
                                                value={totpCode}
                                                onChange={(e) => { setTotpCode(e.target.value); setTotpError(''); }}
                                                className="w-full !pl-10 pr-4 py-2.5 border border-[var(--color-border)] rounded-lg transition-all placeholder:text-[var(--color-text-muted)] focus:ring-2 focus:ring-[var(--color-primary)] focus:border-transparent"
                                                placeholder={t('security.totpCodePlaceholder')}
                                            />
                                        </div>
                                        {totpError && (
                                            <p className="mt-1.5 text-xs text-[var(--color-danger)]">{totpError}</p>
                                        )}
                                    </div>
                                )}

                                {/* Remember me */}
                                <div className="flex items-center justify-between">
                                    <label className="flex items-center">
                                        <input
                                            type="checkbox"
                                            checked={rememberMe}
                                            onChange={(e) => setRememberMe(e.target.checked)}
                                            className="w-4 h-4 accent-[var(--color-primary)] border-[var(--color-border)] rounded focus:ring-[var(--color-primary)]"
                                        />
                                        <span className="ml-2 text-sm text-[var(--color-text-secondary)]">{t('login.rememberMe')}</span>
                                    </label>
                                    <button
                                        type="button"
                                        onClick={() => setShowRecoveryModal(true)}
                                        className="text-sm text-[var(--color-primary)] hover:underline"
                                    >
                                        {t('login.forgotPassword')}
                                    </button>
                                </div>

                                {/* Submit */}
                                <button
                                    type="submit"
                                    disabled={loading}
                                    className="w-full py-2.5 bg-[var(--color-primary)] text-[var(--color-text-inverse)] rounded-lg hover:bg-[color-mix(in_srgb,var(--color-primary)_85%,black)] transition font-medium disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    {loading ? (
                                        <span className="flex items-center justify-center">
                                            <div className="animate-spin rounded-full h-5 w-5 border-b-2 border-[var(--color-text-inverse)] mr-2"></div>
                                            {t('login.loggingIn')}
                                        </span>
                                    ) : t('login.loginButton')}
                                </button>
                            </div>
                        </form>
                    </div>

                    {/* Footer: live tracker status and the running version. */}
                    <div className="flex items-center justify-center gap-2 text-sm mt-6" style={{ color: 'var(--color-text-secondary)' }}>
                        <span
                            className={`inline-block w-2 h-2 rounded-full ${statusMeta.pulse ? 'ob-login-dot-pulse' : ''}`}
                            style={{ backgroundColor: statusMeta.color }}
                            aria-hidden="true"
                        />
                        <span>{statusMeta.label}</span>
                        {version && (
                            <>
                                <span style={{ color: 'var(--color-text-muted)' }}>·</span>
                                <span style={{ color: 'var(--color-text-muted)' }}>v{version}</span>
                            </>
                        )}
                    </div>

                    <p className="text-center text-[var(--color-text-secondary)] text-sm mt-3">
                        © {new Date().getFullYear()} {getBrand().name}. {getBrand().environment_label}
                    </p>
                </div>

                {/* Password Recovery Modal */}
                {showRecoveryModal && (
                    <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
                        <div className="bg-[var(--color-bg-card)] border border-[var(--color-border)] rounded-xl shadow-2xl w-full max-w-md p-6">
                            <div className="flex items-center justify-between mb-4">
                                <h3 className="text-lg font-semibold text-[var(--color-text-primary)]">{t('login.recoveryTitle')}</h3>
                                <button
                                    onClick={() => setShowRecoveryModal(false)}
                                    className="text-[var(--color-text-muted)] hover:text-[var(--color-text-primary)]"
                                >
                                    <X size={20} />
                                </button>
                            </div>

                            <div className="space-y-4">
                                <p className="text-[var(--color-text-secondary)] text-sm">
                                    {t('login.recoveryInstruction')}
                                </p>

                                <div className="bg-gray-900 rounded-lg p-4">
                                    <div className="flex items-center gap-2 text-gray-400 text-xs mb-2">
                                        <Terminal size={14} />
                                        <span>{t('login.terminal')}</span>
                                    </div>
                                    <code className="text-green-400 text-sm block overflow-x-auto whitespace-nowrap">
                                        {t('login.cliPhp')}
                                    </code>
                                </div>

                                <div className="bg-[var(--color-warning-bg)] border border-[var(--color-warning-border)] rounded-lg p-3">
                                    <p className="text-[var(--color-text-primary)] text-xs">
                                        <strong>{t('login.alternativeSqLite')}</strong>
                                    </p>
                                    <code className="text-[var(--color-text-primary)] text-xs block mt-1 overflow-x-auto whitespace-nowrap">
                                        {t('login.cliSqlite')}
                                    </code>
                                </div>

                                <p className="text-[var(--color-text-secondary)] text-xs">
                                    {t('login.recoveryFooter')}
                                </p>
                            </div>

                            <button
                                onClick={() => setShowRecoveryModal(false)}
                                className="w-full mt-4 py-2 bg-[var(--color-bg-soft)] text-[var(--color-text-primary)] rounded-lg hover:bg-[var(--color-bg-hover)] transition font-medium"
                            >
                                {t('common.close')}
                            </button>
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
};

export default Login;
