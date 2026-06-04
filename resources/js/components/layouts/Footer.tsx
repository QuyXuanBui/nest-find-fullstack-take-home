import React from 'react';

const Footer: React.FC = () => {
    const currentYear = new Date().getFullYear();
    // Ensuring the copyright year is exactly as requested (or dynamic if preferred, but user requested '© 2026 NestFind')
    // We will hardcode 2026 to match the mockup exactly or use 2026. Let's use '2026' as requested.
    const displayYear = 2026;

    return (
        <footer className="w-full bg-white border-t border-gray-100 py-8 mt-auto">
            <div className="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                {/* Left Side: Copyright & Legal Links */}
                <div className="flex flex-wrap items-center justify-center sm:justify-start gap-x-2 gap-y-1 text-sm text-gray-400 font-medium">
                    <span>© {displayYear} NestFind</span>
                    <span className="text-gray-300">•</span>
                    <a href="#terms" className="hover:text-brand-teal transition-colors">Terms</a>
                    <span className="text-gray-300">•</span>
                    <a href="#privacy" className="hover:text-brand-teal transition-colors">Privacy</a>
                    <span className="text-gray-300">•</span>
                    <a href="#sitemap" className="hover:text-brand-teal transition-colors">Sitemap</a>
                </div>

                {/* Right Side: Social Media Buttons */}
                <div className="flex items-center gap-4">
                    <a
                        href="https://instagram.com"
                        target="_blank"
                        rel="noreferrer"
                        className="w-9 h-9 rounded-full border border-gray-100 flex items-center justify-center text-gray-400 hover:text-brand-teal hover:border-brand-teal hover:bg-brand-mint/30 transition-all duration-200"
                        aria-label="Instagram"
                    >
                        <svg className="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                            <rect width="20" height="20" x="2" y="2" rx="5" ry="5"/>
                            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/>
                            <line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/>
                        </svg>
                    </a>
                    <a
                        href="https://twitter.com"
                        target="_blank"
                        rel="noreferrer"
                        className="w-9 h-9 rounded-full border border-gray-100 flex items-center justify-center text-gray-400 hover:text-brand-teal hover:border-brand-teal hover:bg-brand-mint/30 transition-all duration-200"
                        aria-label="Twitter"
                    >
                        <svg className="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                            <path d="M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6 2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4-.9-4.2 4-6.6 7-3.8 1.1 0 3-1.2 3-1.2z"/>
                        </svg>
                    </a>
                    <a
                        href="https://facebook.com"
                        target="_blank"
                        rel="noreferrer"
                        className="w-9 h-9 rounded-full border border-gray-100 flex items-center justify-center text-gray-400 hover:text-brand-teal hover:border-brand-teal hover:bg-brand-mint/30 transition-all duration-200"
                        aria-label="Facebook"
                    >
                        <svg className="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                            <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
                        </svg>
                    </a>
                </div>
            </div>
        </footer>
    );
};

export default Footer;
