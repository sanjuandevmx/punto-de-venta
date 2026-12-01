export type Sale = {
    id: number;
    folio: string;
    sale_date: string;
    warehouse: string;
    user: string;
    payment_method: string;
    subtotal: string;
    discount_amount: string;
    total: string;
    items_count: number;
};

export type SerialOption = {
    id: number;
    product_id: number;
    warehouse_id: number | null;
    serial_number: string;
};

export type SaleCartItem = {
    uid: number;
    product_id: number;
    name: string;
    sku: string | null;
    barcode: string | null;
    unit: string;
    unit_price: number;
    quantity: number;
    serial_numbers: string[];
};

export type SaleStock = {
    product_id: number;
    warehouse_id: number | null;
    quantity: number;
};
