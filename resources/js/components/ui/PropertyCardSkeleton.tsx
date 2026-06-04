import React from "react";

const PropertyCardSkeleton: React.FC = () => (
    <div className="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden flex flex-col animate-pulse">
        <div className="h-48 bg-gradient-to-br from-gray-100 to-gray-50" />
        <div className="p-5 space-y-3">
            <div className="h-4 bg-gray-100 rounded-lg w-3/4" />
            <div className="h-3 bg-gray-100 rounded-lg w-1/2" />
            <div className="h-px bg-gray-50 mt-4" />
            <div className="flex justify-between items-center pt-1">
                <div className="h-4 bg-gray-100 rounded-lg w-1/4" />
                <div className="h-4 bg-amber-50 rounded w-1/5" />
            </div>
        </div>
    </div>
);

export default PropertyCardSkeleton;
