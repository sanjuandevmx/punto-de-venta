export type Supplier = {
    id: number;
    name: string;
    rfc: string | null;
    contact_name: string | null;
    email: string | null;
    phone: string | null;
    address: string | null;
    active: boolean;
    purchases_count?: number;
};

export type Product = {
    id: number;
    name: string;
    sku: string | null;
    description: string | null;
    unit: string;
    cost: string;
    active: boolean;
    stock?: number;
};

export type Purchase = {
    id: number;
    folio: string;
    supplier: string;
    purchase_date: string;
    user: string;
    subtotal: string;
    taxes: string;
    total: string;
    items_count: number;
};

export type PurchaseProductOption = {
    id: number;
    name: string;
    sku: string | null;
    description: string | null;
    unit: string;
    cost: string;
    stock: number;
    search_fields: Record<string, string | null>;
};

export type StockItem = {
    id: number;
    product: string;
    unit: string;
    quantity: number;
};

export type InventoryMovementEntry = {
    id: number;
    product: string;
    type: string;
    quantity: number;
    previous_quantity: number;
    new_quantity: number;
    reference_type: string | null;
    reference_id: number | null;
    user: string;
    created_at: string | null;
};

export type PurchaseCartItem = {
    product_id: number | null;
    quantity: number;
    unit_cost: number;
    tax_rate: number;
};
