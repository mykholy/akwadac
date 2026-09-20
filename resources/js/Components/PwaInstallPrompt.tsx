import React, { useState, useEffect } from 'react';
import { Download, X, Sparkles, Smartphone } from 'lucide-react';

interface BeforeInstallPromptEvent extends Event {
    prompt: () => Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
}

export default function PwaInstallPrompt() {
    const [installPromptEvent, setInstallPromptEvent] = useState<BeforeInstallPromptEvent | null>(null);
    const [isDismissed, setIsDismissed] = useState(false);
    const [isIosPrompt, setIsIosPrompt] = useState(false);

    useEffect(() => {
        // Check if already installed
        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || 
            (window.navigator as unknown as { standalone?: boolean }).standalone === true;
        if (isStandalone) {
            return;
        }

        // Check if dismissed in this session
        const dismissed = sessionStorage.getItem('akwadak_pwa_dismissed');
        if (dismissed) {
            setIsDismissed(true);
        }

        // Handler for Chrome/Android
        const handleBeforeInstallPrompt = (e: Event) => {
            e.preventDefault();
            setInstallPromptEvent(e as BeforeInstallPromptEvent);
        };

        window.addEventListener('beforeinstallprompt', handleBeforeInstallPrompt);

        // Detect iOS Safari
        const isIos = /iPad|iPhone|iPod/.test(navigator.userAgent) && !(window as unknown as { MSStream?: unknown }).MSStream;
        if (isIos && !isStandalone && !dismissed) {
            setIsIosPrompt(true);
        }

        return () => {
            window.removeEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
        };
    }, []);

    const handleInstallClick = async () => {
        if (!installPromptEvent) return;
        
        await installPromptEvent.prompt();
        const choice = await installPromptEvent.userChoice;
        if (choice.outcome === 'accepted') {
            setInstallPromptEvent(null);
        }
    };

    const handleDismiss = () => {
        setIsDismissed(true);
        sessionStorage.setItem('akwadak_pwa_dismissed', 'true');
    };

    if (isDismissed || (!installPromptEvent && !isIosPrompt)) {
        return null;
    }

    return (
        <div className="mb-4 p-3.5 rounded-2xl bg-gradient-to-r from-emerald-950/80 via-slate-900 to-teal-950/80 border border-emerald-500/30 text-slate-100 shadow-xl shadow-black/30 flex items-center justify-between gap-3 animate-in fade-in duration-300">
            <div className="flex items-center gap-3 min-w-0">
                <div className="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center flex-shrink-0">
                    <Smartphone className="w-5 h-5" />
                </div>
                <div className="min-w-0">
                    <div className="text-xs font-bold text-white flex items-center gap-1.5 truncate">
                        <span>تثبيت تطبيق أكوادك PWA</span>
                        <Sparkles className="w-3.5 h-3.5 text-emerald-400 flex-shrink-0" />
                    </div>
                    <p className="text-[11px] text-slate-400 truncate">
                        {isIosPrompt 
                            ? 'اضغط على زر المشاركة ثم "إضافة إلى الشاشة الرئيسية"' 
                            : 'وصول أسرع، وتجربة شحن سلسة بدون متصفح'}
                    </p>
                </div>
            </div>

            <div className="flex items-center gap-1.5 flex-shrink-0">
                {installPromptEvent && (
                    <button
                        onClick={handleInstallClick}
                        className="px-3 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs flex items-center gap-1 shadow-md shadow-emerald-500/20 transition min-h-[36px]"
                    >
                        <Download className="w-3.5 h-3.5" />
                        <span>تثبيت</span>
                    </button>
                )}
                <button
                    onClick={handleDismiss}
                    className="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition min-w-[32px] min-h-[32px] flex items-center justify-center"
                    aria-label="إغلاق التنبيه"
                >
                    <X className="w-4 h-4" />
                </button>
            </div>
        </div>
    );
}
