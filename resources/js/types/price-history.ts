export type PriceHistoryRow = {
    id: number;
    purchase_id: number;
    invoice_number: string;
    purchase_date: string;
    product_id: number;
    product: string;
    sku: string | null;
    supplier_id: number;
    supplier: string;
    quantity: number;
    unit_of_measure: string;
    original_unit_price: number;
    discount_amount: number;
    discount_per_unit: number;
    net_unit_cost: number;
    tax_rate: number;
    tax_amount: number;
    gross_unit_cost: number;
    currency: string;
    base_quantity: number | null;
    base_unit: string | null;
    normalized_net_unit_cost: number | null;
    normalized_gross_unit_cost: number | null;
    conversion_available: boolean;
};

export type PriceIndicators = {
    last_net_unit_cost: number | null;
    last_gross_unit_cost: number | null;
    average_net_unit_cost: number | null;
    average_gross_unit_cost: number | null;
    minimum_net_unit_cost: number | null;
    maximum_net_unit_cost: number | null;
    minimum_gross_unit_cost: number | null;
    maximum_gross_unit_cost: number | null;
    last_purchase_date: string | null;
    last_supplier: string | null;
    variation_percent: number | null;
    records: number;
};

export type ProviderComparison = {
    supplier_id: number;
    supplier: string;
    last_purchase_date: string;
    last_net_unit_cost: number;
    last_gross_unit_cost: number;
    average_net_unit_cost: number;
    count: number;
    variation_percent: number | null;
    conversion_available: boolean;
};

export type PriceAlert = {
    id: number;
    product: string;
    supplier: string;
    previous_cost: string;
    new_cost: string;
    variation_percent: string;
    purchase_date: string;
    status: string;
};
