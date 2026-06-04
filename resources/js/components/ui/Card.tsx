import React, { useState } from "react";
import { Heart, Star, MapPin } from "lucide-react";
import Badge from "./Badge";

interface CardProps {
    children: React.ReactNode;
    className?: string;
}

export const Card: React.FC<CardProps> = ({ children, className = "" }) => {
    return (
        <div
            className={`bg-white rounded-2xl border border-gray-100 shadow-sm transition-all duration-300 hover:shadow-md ${className}`}
        >
            {children}
        </div>
    );
};

// 1. Stats Card
interface StatsCardProps {
    label: string;
    value: string;
    className?: string;
}

export const StatsCard: React.FC<StatsCardProps> = ({
    label,
    value,
    className = "",
}) => {
    return (
        <div
            className={`bg-white rounded-2xl border border-gray-100 p-6 shadow-sm flex flex-col justify-between min-h-[120px] transition-all duration-300 hover:shadow-md hover:border-gray-200 ${className}`}
        >
            <span className="text-xs font-bold uppercase tracking-wider text-gray-400">
                {label}
            </span>
            <span className="text-3xl font-extrabold text-brand-dark mt-2">
                {value}
            </span>
        </div>
    );
};

// 2. Property Card
interface PropertyCardProps {
    title: string;
    location: string;
    price: string;
    rating: number;
    tag?: "New" | "Top pick";
    iconBgClass: string;
    iconColorClass: string;
    icon: React.ReactNode;
    likedInitial?: boolean;
    className?: string;
}

export const PropertyCard: React.FC<PropertyCardProps> = ({
    title,
    location,
    price,
    rating,
    tag,
    iconBgClass,
    iconColorClass,
    icon,
    likedInitial = false,
    className = "",
}) => {
    const [liked, setLiked] = useState(likedInitial);

    return (
        <div
            className={`bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden flex flex-col group transition-all duration-300 hover:shadow-md hover:translate-y-[-4px] ${className}`}
        >
            {/* Image/Icon Tinted Area */}
            <div
                className={`relative h-48 w-full flex items-center justify-center transition-transform duration-300 ${iconBgClass}`}
            >
                {/* Tag */}
                {tag && (
                    <div className="absolute top-4 left-4 z-10">
                        <Badge variant="teal">{tag}</Badge>
                    </div>
                )}

                {/* Heart Button */}
                <button
                    onClick={(e) => {
                        e.preventDefault();
                        setLiked(!liked);
                    }}
                    className="absolute top-4 right-4 z-10 w-8 h-8 rounded-full bg-white flex items-center justify-center shadow-md hover:scale-110 active:scale-95 transition-all cursor-pointer border border-gray-100"
                    aria-label={liked ? "Remove from saved" : "Save listing"}
                >
                    <Heart
                        size={16}
                        className={`transition-colors ${liked ? "fill-red-500 text-red-500" : "text-gray-400 group-hover:text-red-400"}`}
                    />
                </button>

                {/* Main illustrative icon */}
                <div
                    className={`p-6 rounded-2xl transition-transform duration-500 group-hover:scale-110 ${iconColorClass}`}
                >
                    {icon}
                </div>
            </div>

            {/* Content Area */}
            <div className="p-5 flex-1 flex flex-col justify-between">
                <div>
                    {/* Title */}
                    <h3 className="font-bold text-gray-900 group-hover:text-brand-teal transition-colors line-clamp-1">
                        {title}
                    </h3>

                    {/* Location details */}
                    <p className="text-xs text-gray-500 mt-1.5 flex items-center gap-1">
                        <MapPin size={12} className="text-gray-400" />
                        <span>{location}</span>
                    </p>
                </div>

                {/* Bottom Row: Price & Rating */}
                <div className="flex items-center justify-between mt-4 pt-4 border-t border-gray-50">
                    <p>
                        <span className="font-bold text-brand-teal">
                            {price}
                        </span>
                        <span className="text-gray-500 text-xs"> / night</span>
                    </p>
                    <div className="flex items-center gap-1 bg-amber-50 px-2 py-0.5 rounded text-amber-700 text-xs font-semibold">
                        <Star
                            size={12}
                            className="fill-amber-400 text-amber-400"
                        />
                        <span>{rating.toFixed(1)}</span>
                    </div>
                </div>
            </div>
        </div>
    );
};
