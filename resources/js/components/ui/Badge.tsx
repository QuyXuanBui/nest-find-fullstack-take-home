import React from 'react';

interface BadgeProps {
    variant?: 'teal' | 'gray' | 'outline';
    children: React.ReactNode;
    className?: string;
}

const Badge: React.FC<BadgeProps> = ({
    variant = 'teal',
    children,
    className = '',
}) => {
    let baseStyles = 'inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full select-none';
    let variantStyles = '';

    if (variant === 'teal') {
        variantStyles = 'bg-brand-teal text-white';
    } else if (variant === 'gray') {
        variantStyles = 'bg-gray-100 text-gray-800';
    } else if (variant === 'outline') {
        variantStyles = 'bg-transparent border border-gray-300 text-gray-600';
    }

    return (
        <span className={`${baseStyles} ${variantStyles} ${className}`}>
            {children}
        </span>
    );
};

export default Badge;
