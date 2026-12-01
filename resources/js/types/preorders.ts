export type PreOrderSummary = {
    id: number;
    folio: string;
    created_at: string;
    cashier: string;
    items_count: number;
    total: string;
    status: string;
    sale_folio: string | null;
};

export type PreOrderDetail = {
    id: number;
    folio: string;
    created_at: string;
    status: string;
    subtotal: string;
    tax: string;
    total: string;
    notes: string | null;
    cashier: string;
    warehouse: string;
    sale_folio: string | null;
};

export type PreOrderItemView = {
    id: number;
    product: string;
    sku: string | null;
    quantity: number;
    unit_price: string;
    tax_rate: string;
    tax_amount?: string;
    subtotal?: string;
    total: string;
    serials?: string[];
};

export type PreOrderAuditView = {
    id: number;
    action: string;
    user: string;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    created_at: string;
};
