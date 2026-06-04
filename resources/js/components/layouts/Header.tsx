import React from 'react';
import Button from '../ui/Button';

const Header: React.FC = () => {
    return (
        <header className="w-full bg-white">
            <div className="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between">
                {/* Logo Section */}
                <a href="/" className="flex items-center gap-2 group">
                    <span className="text-2xl font-extrabold tracking-tight text-gray-900">
                        nest<span className="text-brand-teal">find</span>
                    </span>
                </a>

                {/* Navigation Links */}
                <nav className="hidden md:flex items-center gap-8">
                    <a
                        href="#explore"
                        className="text-sm font-semibold text-gray-600 hover:text-brand-teal hover:translate-y-[-1px] transition-all duration-200"
                    >
                        Explore
                    </a>
                    <a
                        href="#trips"
                        className="text-sm font-semibold text-gray-600 hover:text-brand-teal hover:translate-y-[-1px] transition-all duration-200"
                    >
                        My trips
                    </a>
                    <a
                        href="#saved"
                        className="text-sm font-semibold text-gray-600 hover:text-brand-teal hover:translate-y-[-1px] transition-all duration-200"
                    >
                        Saved
                    </a>
                    <a
                        href="#host"
                        className="text-sm font-semibold text-gray-600 hover:text-brand-teal hover:translate-y-[-1px] transition-all duration-200"
                    >
                        Host your place
                    </a>
                </nav>

                {/* Authentication Buttons */}
                <div className="flex items-center gap-3">
                    <Button variant="outlined" size="sm" className="px-5 py-2 text-xs font-bold border border-gray-200 bg-white hover:bg-gray-50 text-gray-700">
                        Log in
                    </Button>
                    <Button variant="filled" size="sm" className="px-5 py-2 text-xs font-bold bg-brand-teal text-white hover:bg-brand-teal-hover">
                        Sign up
                    </Button>
                </div>
            </div>
        </header>
    );
};

export default Header;
