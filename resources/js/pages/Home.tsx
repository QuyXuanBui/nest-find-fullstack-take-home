import React, { useState, useEffect, useCallback } from "react";
import Header from "@/components/layouts/Header";
import Footer from "@/components/layouts/Footer";
import Button from "@/components/ui/Button";
import { StatsCard, PropertyCard } from "@/components/ui/Card";
import PropertyCardSkeleton from "@/components/ui/PropertyCardSkeleton";
import { PROPERTY_STYLES } from "@/constants/propertyStyles";
import { isNaturalLanguage } from "@/utils/nlp";
import {
    fetchListings as apiFetchListings,
    fetchAiSearch as apiFetchAiSearch,
} from "@/api/listings";
import type { Listing, AiFeedback } from "@/types/listings";
import {
    MapPin,
    Calendar,
    Users,
    Search,
    Home as HomeIcon,
    Building,
    Building2,
    Star,
    Compass,
    Sparkles,
    TrendingUp,
    Map,
    ArrowRight,
    X,
} from "lucide-react";

// ─── Main Home Component ───────────────────────────────────────────────────────

const Home: React.FC = () => {
    // ── Filter & form state ──────────────────────────────────────────────────
    const [activeFilter, setActiveFilter] = useState("All types");
    const [location, setLocation] = useState("");
    const [checkIn, setCheckIn] = useState("");
    const [checkOut, setCheckOut] = useState("");
    const [guests, setGuests] = useState("1 guest");
    const [showGuestsDropdown, setShowGuestsDropdown] = useState(false);

    // ── Data & loading state ─────────────────────────────────────────────────
    const [listings, setListings] = useState<Listing[]>([]);
    const [loading, setLoading] = useState(false);
    const [aiFeedback, setAiFeedback] = useState<AiFeedback | null>(null);
    const [sectionTitle, setSectionTitle] = useState("Featured in Hanoi");
    const [error, setError] = useState<string | null>(null);

    const filters = [
        { id: "all", label: "All types", icon: <Compass size={16} /> },
        { id: "studio", label: "Studio", icon: <HomeIcon size={16} /> },
        { id: "apartment", label: "Apartment", icon: <Building2 size={16} /> },
        { id: "house", label: "House", icon: <Building size={16} /> },
        {
            id: "top",
            label: "Top rated",
            icon: <Star size={16} className="fill-current" />,
        },
        {
            id: "budget",
            label: "Budget-friendly",
            icon: <TrendingUp size={16} />,
        },
    ];

    // ── API helpers ──────────────────────────────────────────────────────────

    const fetchListings = useCallback(
        async (params: Record<string, string | number> = {}) => {
            setLoading(true);
            setError(null);
            try {
                const res = await apiFetchListings(params);
                setListings(res.data ?? []);
            } catch {
                setError("Failed to load listings. Please try again.");
                setListings([]);
            } finally {
                setLoading(false);
            }
        },
        [],
    );

    const fetchAiSearch = useCallback(async (query: string) => {
        setLoading(true);
        setError(null);
        setAiFeedback(null);
        try {
            const res = await apiFetchAiSearch(query);
            setListings(res.data ?? []);
            setAiFeedback(res.parsed_filters ?? null);
            setSectionTitle("AI Search Results");
        } catch {
            setError("AI search failed. Please try again.");
            setListings([]);
        } finally {
            setLoading(false);
        }
    }, []);

    // ── Initial load ─────────────────────────────────────────────────────────

    useEffect(() => {
        fetchListings({ city: "Hanoi" });
    }, [fetchListings]);

    // ── Search handler ───────────────────────────────────────────────────────

    const handleSearch = useCallback(() => {
        const query = location.trim();
        if (!query) {
            setSectionTitle("Featured in Hanoi");
            setAiFeedback(null);
            fetchListings({ city: "Hanoi" });
            return;
        }

        if (isNaturalLanguage(query)) {
            setSectionTitle("AI Smart Search");
            fetchAiSearch(query);
        } else {
            setSectionTitle(`Results for "${query}"`);
            setAiFeedback(null);
            fetchListings({ city: query });
        }
    }, [location, fetchListings, fetchAiSearch]);

    const handleKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
        if (e.key === "Enter") {
            e.preventDefault();
            handleSearch();
        }
    };

    // ── Filter tag handler ───────────────────────────────────────────────────

    const handleFilterClick = (label: string) => {
        setActiveFilter(label);
        setAiFeedback(null);

        if (label === "All types") {
            setSectionTitle("All Listings");
            fetchListings();
        } else if (label === "Top rated") {
            setSectionTitle("Top Rated Properties");
            fetchListings({ rating_min: 4.8 });
        } else if (label === "Budget-friendly") {
            setSectionTitle("Budget-Friendly Stays");
            fetchListings({ price_max: 50 });
        } else {
            setSectionTitle(`${label} Listings`);
            fetchListings({ type: label });
        }
    };

    const handleClearAi = () => {
        setAiFeedback(null);
        setLocation("");
        setSectionTitle("Featured in Hanoi");
        setActiveFilter("All types");
        fetchListings({ city: "Hanoi" });
    };

    // ─────────────────────────────────────────────────────────────────────────

    return (
        <div className="min-h-screen bg-white flex flex-col font-sans text-brand-dark antialiased">
            <Header />

            {/* ── Hero / Search Section ───────────────────────────────────── */}
            <div className="bg-brand-mint pt-10 pb-16 px-6 border-b border-emerald-100/40">
                <div className="max-w-7xl mx-auto flex flex-col items-center text-center">
                    {/* Hero Heading */}
                    <h1 className="text-4xl md:text-5xl lg:text-6xl font-black text-brand-teal tracking-tight leading-tight max-w-4xl">
                        Find your perfect stay
                    </h1>
                    <p className="text-lg md:text-xl text-emerald-800/80 font-medium mt-4 max-w-4xl">
                        Thousands of apartments, studios, and homes across
                        Vietnam and beyond
                    </p>

                    {/* ── Search Bar ─────────────────────────────────────── */}
                    <div className="w-full max-w-5xl bg-white rounded-3xl border border-emerald-100/70 shadow-lg shadow-emerald-950/5 mt-10 p-2 md:p-3 flex flex-col lg:flex-row items-center gap-2 lg:gap-0">
                        {/* Location / AI Query Input */}
                        <div className="flex-1 w-full flex items-center gap-3 px-4 py-2 border-b lg:border-b-0 lg:border-r border-gray-100">
                            <Search
                                className="text-brand-teal shrink-0 animate-pulse"
                                size={20}
                            />
                            <div className="w-full text-left">
                                <label className="block text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                    Location or AI Query
                                </label>
                                <input
                                    id="search-input"
                                    type="text"
                                    value={location}
                                    onChange={(e) =>
                                        setLocation(e.target.value)
                                    }
                                    onKeyDown={handleKeyDown}
                                    placeholder="Search by city, district, or landmark"
                                    className="w-full text-sm font-semibold text-gray-800 placeholder-gray-400 bg-transparent border-none outline-none focus:ring-0 p-0"
                                />
                            </div>
                        </div>

                        {/* Check-in */}
                        <div className="w-full lg:w-48 flex items-center gap-3 px-4 py-2 border-b lg:border-b-0 lg:border-r border-gray-100 cursor-pointer">
                            <Calendar
                                className="text-brand-teal shrink-0"
                                size={20}
                            />
                            <div className="w-full text-left">
                                <label className="block text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                    Check-in
                                </label>
                                <input
                                    type="date"
                                    value={checkIn}
                                    onChange={(e) => setCheckIn(e.target.value)}
                                    className="w-full text-sm font-semibold text-gray-800 bg-transparent border-none outline-none focus:ring-0 p-0 cursor-pointer"
                                />
                            </div>
                        </div>

                        {/* Check-out */}
                        <div className="w-full lg:w-48 flex items-center gap-3 px-4 py-2 border-b lg:border-b-0 lg:border-r border-gray-100 cursor-pointer">
                            <Calendar
                                className="text-brand-teal shrink-0"
                                size={20}
                            />
                            <div className="w-full text-left">
                                <label className="block text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                    Check-out
                                </label>
                                <input
                                    type="date"
                                    value={checkOut}
                                    onChange={(e) =>
                                        setCheckOut(e.target.value)
                                    }
                                    className="w-full text-sm font-semibold text-gray-800 bg-transparent border-none outline-none focus:ring-0 p-0 cursor-pointer"
                                />
                            </div>
                        </div>

                        {/* Guests */}
                        <div
                            className="w-full lg:w-48 flex items-center gap-3 px-4 py-2 relative cursor-pointer select-none"
                            onClick={() =>
                                setShowGuestsDropdown(!showGuestsDropdown)
                            }
                        >
                            <Users
                                className="text-brand-teal shrink-0"
                                size={20}
                            />
                            <div className="w-full text-left">
                                <label className="block text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                    Guests
                                </label>
                                <span className="text-sm font-semibold text-gray-800 block">
                                    {guests}
                                </span>
                            </div>
                            {showGuestsDropdown && (
                                <div className="absolute top-full left-0 right-0 mt-2 bg-white rounded-2xl border border-gray-100 shadow-xl z-20 py-2 text-left">
                                    {[
                                        "1 guest",
                                        "2 guests",
                                        "3 guests",
                                        "4+ guests",
                                    ].map((g) => (
                                        <div
                                            key={g}
                                            onClick={(e) => {
                                                e.stopPropagation();
                                                setGuests(g);
                                                setShowGuestsDropdown(false);
                                            }}
                                            className="px-4 py-2 hover:bg-brand-mint text-sm text-gray-700 font-semibold cursor-pointer"
                                        >
                                            {g}
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>

                        {/* Search Button */}
                        <div className="w-full lg:w-auto p-1 shrink-0">
                            <Button
                                variant="filled"
                                size="lg"
                                onClick={handleSearch}
                                className="w-full lg:w-auto bg-brand-teal hover:bg-brand-teal-hover text-white rounded-2xl py-3.5 px-6 font-bold shadow-md shadow-emerald-700/10"
                            >
                                Search
                            </Button>
                        </div>
                    </div>

                    {/* Filter Tags Row */}
                    <div className="w-full max-w-5xl mt-8 flex flex-wrap items-center justify-center gap-2.5">
                        {filters.map((filter) => (
                            <Button
                                key={filter.id}
                                variant="tag"
                                active={activeFilter === filter.label}
                                onClick={() => handleFilterClick(filter.label)}
                                icon={filter.icon}
                                className="font-semibold text-xs py-2 px-4 shadow-sm"
                            >
                                {filter.label}
                            </Button>
                        ))}
                    </div>

                    {/* ── AI Feedback Pills ───────────────────────────────── */}
                    {aiFeedback && (
                        <div className="w-full max-w-5xl mt-5 flex flex-wrap items-center gap-2 animate-[fadeIn_0.4s_ease]">
                            <span className="flex items-center gap-1.5 text-xs font-bold text-emerald-700 uppercase tracking-wider">
                                <Sparkles
                                    size={13}
                                    className="text-emerald-500"
                                />
                                AI understood:
                            </span>

                            {aiFeedback.property_type && (
                                <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-xs font-semibold text-blue-700">
                                    🏠 {aiFeedback.property_type}
                                </span>
                            )}
                            {aiFeedback.location_city && (
                                <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-100 text-xs font-semibold text-emerald-700">
                                    <MapPin size={11} />{" "}
                                    {aiFeedback.location_city}
                                    {aiFeedback.location_district
                                        ? ` · ${aiFeedback.location_district}`
                                        : ""}
                                </span>
                            )}
                            {aiFeedback.price_max && (
                                <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-amber-50 border border-amber-100 text-xs font-semibold text-amber-700">
                                    💰 Max ${aiFeedback.price_max}/night
                                </span>
                            )}
                            {aiFeedback.price_min && (
                                <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-amber-50 border border-amber-100 text-xs font-semibold text-amber-700">
                                    💰 From ${aiFeedback.price_min}/night
                                </span>
                            )}
                            {aiFeedback.beds && (
                                <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-purple-50 border border-purple-100 text-xs font-semibold text-purple-700">
                                    🛏 {aiFeedback.beds}+ beds
                                </span>
                            )}
                            {aiFeedback.keywords &&
                                aiFeedback.keywords.length > 0 && (
                                    <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-pink-50 border border-pink-100 text-xs font-semibold text-pink-700">
                                        🔑{" "}
                                        {aiFeedback.keywords
                                            .slice(0, 3)
                                            .join(", ")}
                                    </span>
                                )}

                            <button
                                onClick={handleClearAi}
                                className="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-gray-100 border border-gray-200 text-xs font-semibold text-gray-500 hover:bg-gray-200 transition-colors cursor-pointer"
                            >
                                <X size={11} /> Clear
                            </button>
                        </div>
                    )}
                </div>
            </div>

            {/* ── Main Content ────────────────────────────────────────────── */}
            <main className="px-6 py-16 bg-gray-100">
                <div className="max-w-7xl mx-auto w-full flex flex-col gap-16">
                    {/* Stats */}
                    <section className="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <StatsCard label="Active Listings" value="12,400+" />
                        <StatsCard label="Cities Covered" value="48" />
                        <StatsCard label="Avg. Price / Night" value="$38" />
                    </section>

                    {/* ── Listings Section ────────────────────────────────── */}
                    <section>
                        {/* Section Header */}
                        <div className="flex items-center justify-between mb-8">
                            <h2 className="text-2xl md:text-3xl font-extrabold text-gray-900 tracking-tight flex items-center gap-2">
                                {aiFeedback && (
                                    <Sparkles
                                        size={22}
                                        className="text-emerald-500 shrink-0"
                                    />
                                )}
                                {sectionTitle}
                            </h2>
                            <a
                                href="#explore"
                                className="group inline-flex items-center gap-1 text-sm font-bold text-brand-teal hover:text-brand-teal-hover transition-colors"
                            >
                                See all
                                <ArrowRight
                                    size={16}
                                    className="group-hover:translate-x-1 transition-transform"
                                />
                            </a>
                        </div>

                        {/* Error State */}
                        {error && (
                            <div className="rounded-2xl bg-red-50 border border-red-100 p-6 text-center text-sm font-semibold text-red-600">
                                {error}
                            </div>
                        )}

                        {/* Properties Grid */}
                        {!error && (
                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                                {loading ? (
                                    Array.from({ length: 4 }).map((_, i) => (
                                        <PropertyCardSkeleton key={i} />
                                    ))
                                ) : listings.length === 0 ? (
                                    <div className="col-span-4 text-center py-20 text-gray-400 font-semibold">
                                        No listings found. Try a different
                                        search.
                                    </div>
                                ) : (
                                    listings.map((listing) => {
                                        const style =
                                            PROPERTY_STYLES[
                                                listing.property_type
                                            ] ?? PROPERTY_STYLES["Apartment"];
                                        return (
                                            <PropertyCard
                                                key={listing.id}
                                                title={listing.title}
                                                location={`${listing.location_city} · ${listing.location_district} · ${listing.beds} bed${listing.beds > 1 ? "s" : ""} · ${listing.baths} bath${listing.baths > 1 ? "s" : ""}`}
                                                price={`$${parseFloat(listing.price_per_night).toFixed(0)}`}
                                                rating={listing.rating}
                                                iconBgClass={style.iconBgClass}
                                                iconColorClass={
                                                    style.iconColorClass
                                                }
                                                icon={style.icon}
                                            />
                                        );
                                    })
                                )}
                            </div>
                        )}
                    </section>

                    {/* Map Callout Banner */}
                    <section>
                        <div className="bg-brand-mint border border-emerald-100/60 rounded-3xl p-6 md:p-8 flex flex-col md:flex-row items-center justify-between gap-6 shadow-sm hover:shadow-md transition-all duration-300">
                            <div className="flex flex-col md:flex-row items-center gap-4 text-center md:text-left">
                                <div className="w-14 h-14 rounded-2xl bg-brand-teal flex items-center justify-center text-white shadow-sm shrink-0">
                                    <Map size={24} />
                                </div>
                                <div>
                                    <h3 className="text-lg font-bold text-gray-900 leading-tight">
                                        Explore listings on the map
                                    </h3>
                                    <p className="text-sm text-emerald-800/80 mt-1 font-medium">
                                        See prices in real time as you zoom and
                                        pan around any city
                                    </p>
                                </div>
                            </div>
                            <Button
                                variant="filled"
                                className="bg-brand-teal hover:bg-brand-teal-hover text-white font-bold py-3.5 px-6 rounded-2xl flex items-center gap-2 cursor-pointer shadow-md shadow-emerald-700/10 active:scale-[0.98]"
                                icon={<Map size={18} />}
                                iconPosition="right"
                            >
                                Open map
                            </Button>
                        </div>
                    </section>
                </div>
            </main>

            <Footer />
        </div>
    );
};

export default Home;
