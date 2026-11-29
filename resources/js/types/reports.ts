export type ReportFilters = {
    period: string;
    from: string;
    to: string;
    warehouse_id: string | null;
    user_id: string | null;
};

export type ReportSummary = {
    sales_count: number;
    total_sold: number | string;
    products_sold: number;
    distinct_products: number;
    discounts: number | string;
    cancellations_count: number;
    cancellations_total: number | string;
    returns_count: number;
    returns_total: number | string;
};

export type ReportRankingRow = {
    name?: string;
    label?: string;
    product?: string;
    method?: string;
    count: number;
    quantity?: number;
    total: number | string;
    amount?: number | string;
};

export type ReportSale = {
    id: number;
    folio: string;
    sale_date: string;
    warehouse: string;
    user: string;
    payment_method: string;
    status: string;
    total: string;
};

export type ReportReturn = {
    id: number;
    folio: string;
    warehouse: string;
    user: string;
    total: string;
    created_at: string;
};
