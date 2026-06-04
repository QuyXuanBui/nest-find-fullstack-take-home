export const VI_KEYWORDS = [
    "ở ",
    "tại ",
    "dưới",
    "trên",
    "gần",
    "yên tĩnh",
    "ban công",
    "thoáng",
    "làm việc",
    "bể bơi",
    "hồ bơi",
    "sân vườn",
    "view",
    "giá",
    "phòng",
    "căn",
    "triệu",
    "đô",
    "quận",
    "biệt thự",
];

export function isNaturalLanguage(query: string): boolean {
    const lower = query.toLowerCase();
    const wordCount = lower.trim().split(/\s+/).length;

    if (wordCount >= 5) {
        return true;
    }

    return VI_KEYWORDS.some((kw) => lower.includes(kw));
}
