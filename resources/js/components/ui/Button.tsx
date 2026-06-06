import React from "react";

interface ButtonProps extends React.ButtonHTMLAttributes<HTMLButtonElement> {
    variant?: "filled" | "outlined" | "ghost" | "tag";
    size?: "sm" | "md" | "lg";
    active?: boolean;
    icon?: React.ReactNode;
    iconPosition?: "left" | "right";
}

const Button: React.FC<ButtonProps> = ({
    variant = "filled",
    size = "md",
    active = false,
    icon,
    iconPosition = "left",
    className = "",
    children,
    ...props
}) => {
    // Base styles
    let baseStyles =
        "inline-flex items-center justify-center font-medium transition-all duration-200 focus:outline-none cursor-pointer";

    // Variant styles
    let variantStyles = "";
    if (variant === "filled") {
        variantStyles =
            "bg-brand-teal text-white hover:bg-brand-teal-hover shadow-sm active:scale-[0.98]";
    } else if (variant === "outlined") {
        variantStyles =
            "border-2 border-brand-teal text-brand-teal hover:bg-brand-mint active:scale-[0.98]";
    } else if (variant === "ghost") {
        variantStyles = "text-gray-600 hover:text-brand-dark hover:bg-gray-100";
    } else if (variant === "tag") {
        baseStyles =
            "inline-flex items-center justify-center font-medium transition-all duration-200 focus:outline-none rounded-full border cursor-pointer select-none";
        if (active) {
            variantStyles =
                "bg-brand-teal text-white border-brand-teal shadow-sm";
        } else {
            variantStyles =
                "bg-white border-gray-200 text-gray-700 hover:border-brand-teal hover:text-brand-teal";
        }
    }

    // Size styles
    let sizeStyles = "";
    if (variant === "tag") {
        if (size === "sm") sizeStyles = "px-3 py-1 text-xs gap-1.5";
        else if (size === "lg") sizeStyles = "px-6 py-3 text-base gap-2.5";
        else sizeStyles = "px-4 py-2 text-sm gap-2"; // md
    } else {
        if (size === "sm")
            sizeStyles = "px-3 py-1.5 text-xs rounded-md gap-1.5";
        else if (size === "lg")
            sizeStyles = "px-6 py-3 text-base rounded-xl gap-2.5";
        else sizeStyles = "px-5 py-2.5 text-sm rounded-lg gap-2"; // md
    }

    return (
        <button
            type="button"
            className={`${baseStyles} ${variantStyles} ${sizeStyles} ${className}`}
            {...props}
        >
            {icon && iconPosition === "left" && (
                <span className="flex items-center justify-center shrink-0">
                    {icon}
                </span>
            )}
            {children}
            {icon && iconPosition === "right" && (
                <span className="flex items-center justify-center shrink-0">
                    {icon}
                </span>
            )}
        </button>
    );
};

export default Button;
