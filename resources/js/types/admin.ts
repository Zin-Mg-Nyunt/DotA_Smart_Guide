export type AdminFeedback = {
    id: number;
    status: string;
    type: string;
    targetType: string;
    targetCode: string;
    targetName: string | null;
    version: string | null;
    comment: string;
    context: Record<string, unknown> | null;
    adminNote: string | null;
    user: { name: string; email: string } | null;
    createdAt: string | null;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
