import React from "react";
import { Home as HomeIcon, Building, Building2 } from "lucide-react";

export const PROPERTY_STYLES: Record<
    string,
    { iconBgClass: string; iconColorClass: string; icon: React.ReactNode }
> = {
    Studio: {
        iconBgClass: "bg-blue-100/60",
        iconColorClass: "text-blue-600",
        icon: <HomeIcon size={54} strokeWidth={1.5} />,
    },
    Apartment: {
        iconBgClass: "bg-amber-100/60",
        iconColorClass: "text-amber-600",
        icon: <Building size={54} strokeWidth={1.5} />,
    },
    House: {
        iconBgClass: "bg-emerald-100/60",
        iconColorClass: "text-emerald-600",
        icon: <Building2 size={54} strokeWidth={1.5} />,
    },
    Villa: {
        iconBgClass: "bg-pink-100/60",
        iconColorClass: "text-pink-600",
        icon: <HomeIcon size={54} strokeWidth={1.5} />,
    },
};
