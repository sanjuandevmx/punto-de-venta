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
    barcode: string | null;
    description: string | null;
    unit: string;
    cost: string;
    price: string;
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
    barcode: string | null;
    description: string | null;
    unit: string;
    cost: string;
    price: string;
    stock: number;
    search_fields: Record<string, string | null>;
};

export type Warehouse = {
    id: number;
    name: string;
    code: string;
    type: string;
    active: boolean;
    address?: string | null;
    is_main?: boolean;
    products_count?: number;
};

export type StockItem = {
    id: number;
    product_id: number;
    product: string;
    sku: string | null;
    warehouse_id: number | null;
    warehouse: string;
    unit: string;
    quantity: number;
    negative: boolean;
};

export type InventoryMovementEntry = {
    id: number;
    product: string;
    warehouse: string;
    type: string;
    quantity: number;
    previous_quantity: number;
    new_quantity: number;
    reference_type: string | null;
    reference_id: number | null;
    user: string;
    created_at: string | null;
};

export type InventoryFilters = {
    warehouse_id: string | null;
    q: string;
    type: string;
    negative_only: boolean;
};

export type TransferProduct = {
    id: number;
    name: string;
    sku: string | null;
    unit: string;
};

export type TransferStock = {
    product_id: number;
    warehouse_id: number | null;
    quantity: number;
};

export type PendingSerialRow = {
    product_id: number;
    product: string;
    sku: string | null;
    warehouse_id: number | null;
    warehouse: string;
    quantity: number;
    assigned: number;
    pending: number;
};

export type SerialHistoryEntry = {
    id: number;
    serial_number: string;
    product: string;
    warehouse: string;
    status: string;
    sale_folio: string | null;
    transfer: string | null;
    created_at: string;
};

export type PurchaseCartItem = {
    product_id: number | null;
    quantity: number;
    unit_cost: number;
    discount_amount?: number;
    tax_rate: number;
};
