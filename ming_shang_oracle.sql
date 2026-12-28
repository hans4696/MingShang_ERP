-- =============================================================================
-- Ming Shang Technology (Malaysia) Sdn. Bhd. — Integrated Operational Database
-- Converted from MySQL (ming_shang_erp) to Oracle XE 21c SQL
-- Total Tables: 35 (Ordered by Foreign Key Dependencies: Parents First)
-- Generated: 2026-12-28 20:21:57
-- =============================================================================

-- Prevent SQL*Plus / SQL Developer from treating & in text values as prompts
SET DEFINE OFF;

-- =============================================================================
-- PART 1: TABLE DEFINITIONS (DDL) — 35 TABLES IN TOPOLOGICAL ORDER
-- =============================================================================

-- 1. CUSTOMER
CREATE TABLE CUSTOMER (
    customer_id                VARCHAR2(12) NOT NULL,
    company_name               VARCHAR2(100) NOT NULL,
    contact_person             VARCHAR2(60) NOT NULL,
    contact_email              VARCHAR2(100),
    phone_no                   VARCHAR2(20),
    billing_address            VARCHAR2(200) NOT NULL,
    shipping_address           VARCHAR2(200) NOT NULL,
    credit_terms               VARCHAR2(15) NOT NULL,
    PRIMARY KEY (customer_id),
    CONSTRAINT uk_customer_company UNIQUE (company_name),
    CONSTRAINT chk_cust_credit CHECK (credit_terms IN ('COD','NET 30','NET 60','NET 90'))
);

-- 2. DEPARTMENT
CREATE TABLE DEPARTMENT (
    dept_id                    VARCHAR2(10) NOT NULL,
    dept_name                  VARCHAR2(60) NOT NULL,
    location                   VARCHAR2(80),
    PRIMARY KEY (dept_id),
    CONSTRAINT uk_department_name UNIQUE (dept_name)
);

-- 3. EMPLOYEE
CREATE TABLE EMPLOYEE (
    emp_id                     VARCHAR2(10) NOT NULL,
    dept_id                    VARCHAR2(10) NOT NULL,
    first_name                 VARCHAR2(40) NOT NULL,
    last_name                  VARCHAR2(40) NOT NULL,
    job_title                  VARCHAR2(60) NOT NULL,
    email                      VARCHAR2(100) NOT NULL,
    phone_no                   VARCHAR2(20),
    hire_date                  DATE NOT NULL,
    employment_status          VARCHAR2(15) NOT NULL,
    PRIMARY KEY (emp_id),
    CONSTRAINT uk_employee_email UNIQUE (email),
    CONSTRAINT fk_employee_dept FOREIGN KEY (dept_id) REFERENCES DEPARTMENT (dept_id),
    CONSTRAINT chk_emp_status CHECK (employment_status IN ('ACTIVE','PROBATION','RESIGNED'))
);

-- 4. PRODUCT
CREATE TABLE PRODUCT (
    product_id                 VARCHAR2(15) NOT NULL,
    product_name               VARCHAR2(100) NOT NULL,
    category                   VARCHAR2(40) NOT NULL,
    description                VARCHAR2(255),
    unit_price                 NUMBER(10,2) NOT NULL,
    product_status             VARCHAR2(15) NOT NULL,
    PRIMARY KEY (product_id),
    CONSTRAINT chk_prod_price CHECK (unit_price > 0),
    CONSTRAINT chk_prod_status CHECK (product_status IN ('ACTIVE','DISCONTINUED','PROTOTYPE'))
);

-- 5. RAW_MATERIAL
CREATE TABLE RAW_MATERIAL (
    material_id                VARCHAR2(15) NOT NULL,
    material_name              VARCHAR2(100) NOT NULL,
    material_type              VARCHAR2(40) NOT NULL,
    unit_of_measure            VARCHAR2(15) NOT NULL,
    unit_cost                  NUMBER(10,2) NOT NULL,
    reorder_level              NUMBER(10,2) NOT NULL,
    PRIMARY KEY (material_id),
    CONSTRAINT chk_mat_cost CHECK (unit_cost >= 0),
    CONSTRAINT chk_mat_reorder CHECK (reorder_level >= 0)
);

-- 6. SALES_ORDER
CREATE TABLE SALES_ORDER (
    so_id                      VARCHAR2(15) NOT NULL,
    customer_id                VARCHAR2(12) NOT NULL,
    sales_rep_id               VARCHAR2(10) NOT NULL,
    order_date                 DATE NOT NULL,
    promised_delivery_date     DATE NOT NULL,
    total_amount               NUMBER(12,2) NOT NULL,
    order_status               VARCHAR2(15) NOT NULL,
    PRIMARY KEY (so_id),
    CONSTRAINT fk_so_customer FOREIGN KEY (customer_id) REFERENCES CUSTOMER (customer_id),
    CONSTRAINT fk_so_sales_rep FOREIGN KEY (sales_rep_id) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT chk_so_delivery_date CHECK (promised_delivery_date >= order_date),
    CONSTRAINT chk_so_total CHECK (total_amount >= 0),
    CONSTRAINT chk_so_status CHECK (order_status IN ('CONFIRMED','IN_PLANNING','PARTIAL','COMPLETED','CANCELLED'))
);

-- 7. SALES_ORDER_LINE
CREATE TABLE SALES_ORDER_LINE (
    so_id                      VARCHAR2(15) NOT NULL,
    line_no                    NUMBER(10) NOT NULL,
    product_id                 VARCHAR2(15) NOT NULL,
    quantity_ordered           NUMBER(10) NOT NULL,
    unit_selling_price         NUMBER(10,2) NOT NULL,
    subtotal                   NUMBER(12,2) NOT NULL,
    PRIMARY KEY (so_id,line_no),
    CONSTRAINT fk_sol_product FOREIGN KEY (product_id) REFERENCES PRODUCT (product_id),
    CONSTRAINT fk_sol_so FOREIGN KEY (so_id) REFERENCES SALES_ORDER (so_id),
    CONSTRAINT chk_sol_qty CHECK (quantity_ordered >= 1),
    CONSTRAINT chk_sol_price CHECK (unit_selling_price > 0),
    CONSTRAINT chk_sol_subtotal CHECK (subtotal >= 0)
);

-- 8. SUPPLIER
CREATE TABLE SUPPLIER (
    supplier_id                VARCHAR2(12) NOT NULL,
    supplier_name              VARCHAR2(100) NOT NULL,
    contact_person             VARCHAR2(60) NOT NULL,
    contact_email              VARCHAR2(100),
    phone_no                   VARCHAR2(20),
    office_address             VARCHAR2(200) NOT NULL,
    payment_terms              VARCHAR2(15) NOT NULL,
    lead_time                  NUMBER(10) NOT NULL,
    PRIMARY KEY (supplier_id),
    CONSTRAINT uk_supplier_name UNIQUE (supplier_name),
    CONSTRAINT chk_sup_payment CHECK (payment_terms IN ('COD','NET 30','NET 60','NET 90')),
    CONSTRAINT chk_sup_lead_time CHECK (lead_time >= 0)
);

-- 9. BOM_HEADER
CREATE TABLE BOM_HEADER (
    bom_id                     VARCHAR2(15) NOT NULL,
    product_id                 VARCHAR2(15) NOT NULL,
    created_by                 VARCHAR2(10) NOT NULL,
    revision_no                VARCHAR2(10) NOT NULL,
    effective_date             DATE NOT NULL,
    is_active                  CHAR(1) NOT NULL,
    PRIMARY KEY (bom_id),
    CONSTRAINT uk_bom_prod_rev UNIQUE (product_id,revision_no),
    CONSTRAINT fk_bom_creator FOREIGN KEY (created_by) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_bom_product FOREIGN KEY (product_id) REFERENCES PRODUCT (product_id),
    CONSTRAINT chk_bom_active CHECK (is_active IN ('Y','N'))
);

-- 10. DELIVERY_ORDER
CREATE TABLE DELIVERY_ORDER (
    do_id                      VARCHAR2(15) NOT NULL,
    so_id                      VARCHAR2(15) NOT NULL,
    prepared_by                VARCHAR2(10) NOT NULL,
    packing_list_no            VARCHAR2(25) NOT NULL,
    dispatch_date              DATE NOT NULL,
    customer_sign_off_status   VARCHAR2(15) NOT NULL,
    PRIMARY KEY (do_id),
    CONSTRAINT uk_do_packing_list UNIQUE (packing_list_no),
    CONSTRAINT fk_do_prepared_by FOREIGN KEY (prepared_by) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_do_so FOREIGN KEY (so_id) REFERENCES SALES_ORDER (so_id),
    CONSTRAINT chk_do_signoff CHECK (customer_sign_off_status IN ('PENDING','DELIVERED','REJECTED'))
);

-- 11. ENGINEERING_MATERIAL_REQUEST
CREATE TABLE ENGINEERING_MATERIAL_REQUEST (
    emr_id                     VARCHAR2(15) NOT NULL,
    material_id                VARCHAR2(15) NOT NULL,
    engineer_id                VARCHAR2(10) NOT NULL,
    quantity_used              NUMBER(10,2) NOT NULL,
    purpose_description        VARCHAR2(255) NOT NULL,
    request_date               DATE NOT NULL,
    PRIMARY KEY (emr_id),
    CONSTRAINT fk_emr_engineer FOREIGN KEY (engineer_id) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_emr_material FOREIGN KEY (material_id) REFERENCES RAW_MATERIAL (material_id),
    CONSTRAINT chk_emr_qty CHECK (quantity_used > 0)
);

-- 12. FINISHED_GOODS_OUTBOUND
CREATE TABLE FINISHED_GOODS_OUTBOUND (
    fg_out_id                  VARCHAR2(15) NOT NULL,
    do_id                      VARCHAR2(15) NOT NULL,
    warehouse_pic_id           VARCHAR2(10) NOT NULL,
    outbound_date              DATE NOT NULL,
    PRIMARY KEY (fg_out_id),
    CONSTRAINT uk_fgout_do UNIQUE (do_id),
    CONSTRAINT fk_fgout_do FOREIGN KEY (do_id) REFERENCES DELIVERY_ORDER (do_id),
    CONSTRAINT fk_fgout_pic FOREIGN KEY (warehouse_pic_id) REFERENCES EMPLOYEE (emp_id)
);

-- 13. LOGISTICS_WAYBILL
CREATE TABLE LOGISTICS_WAYBILL (
    waybill_id                 VARCHAR2(15) NOT NULL,
    do_id                      VARCHAR2(15) NOT NULL,
    carrier_name               VARCHAR2(60) NOT NULL,
    vehicle_plate_no           VARCHAR2(20) NOT NULL,
    driver_name                VARCHAR2(60) NOT NULL,
    shipment_status            VARCHAR2(15) NOT NULL,
    delivery_timestamp         TIMESTAMP,
    PRIMARY KEY (waybill_id),
    CONSTRAINT uk_waybill_do UNIQUE (do_id),
    CONSTRAINT fk_waybill_do FOREIGN KEY (do_id) REFERENCES DELIVERY_ORDER (do_id),
    CONSTRAINT chk_waybill_status CHECK (shipment_status IN ('STAGED','IN_TRANSIT','DELIVERED','FAILED'))
);

-- 14. MANUFACTURING_ORDER
CREATE TABLE MANUFACTURING_ORDER (
    mo_id                      VARCHAR2(15) NOT NULL,
    so_id                      VARCHAR2(15),
    product_id                 VARCHAR2(15) NOT NULL,
    bom_id                     VARCHAR2(15) NOT NULL,
    planner_id                 VARCHAR2(10) NOT NULL,
    planned_quantity           NUMBER(10) NOT NULL,
    completed_quantity         NUMBER(10) DEFAULT 0 NOT NULL,
    scheduled_start_date       DATE NOT NULL,
    scheduled_end_date         DATE NOT NULL,
    mo_status                  VARCHAR2(15) NOT NULL,
    PRIMARY KEY (mo_id),
    CONSTRAINT fk_mo_bom FOREIGN KEY (bom_id) REFERENCES BOM_HEADER (bom_id),
    CONSTRAINT fk_mo_planner FOREIGN KEY (planner_id) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_mo_product FOREIGN KEY (product_id) REFERENCES PRODUCT (product_id),
    CONSTRAINT fk_mo_so FOREIGN KEY (so_id) REFERENCES SALES_ORDER (so_id),
    CONSTRAINT chk_mo_planned_qty CHECK (planned_quantity > 0),
    CONSTRAINT chk_mo_completed_qty CHECK (completed_quantity >= 0),
    CONSTRAINT chk_mo_dates CHECK (scheduled_end_date >= scheduled_start_date),
    CONSTRAINT chk_mo_status CHECK (mo_status IN ('RELEASED','IN_PROGRESS','COMPLETED','CANCELLED'))
);

-- 15. MATERIAL_REQUISITION
CREATE TABLE MATERIAL_REQUISITION (
    mrf_id                     VARCHAR2(15) NOT NULL,
    mo_id                      VARCHAR2(15) NOT NULL,
    issued_by                  VARCHAR2(10) NOT NULL,
    received_by                VARCHAR2(10) NOT NULL,
    issue_date                 DATE NOT NULL,
    mrf_status                 VARCHAR2(15) NOT NULL,
    PRIMARY KEY (mrf_id),
    CONSTRAINT uk_mrf_mo UNIQUE (mo_id),
    CONSTRAINT fk_mrf_issued_by FOREIGN KEY (issued_by) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_mrf_mo FOREIGN KEY (mo_id) REFERENCES MANUFACTURING_ORDER (mo_id),
    CONSTRAINT fk_mrf_received_by FOREIGN KEY (received_by) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT chk_mrf_status CHECK (mrf_status IN ('REQUESTED','ISSUED','PARTIAL'))
);

-- 16. MATERIAL_REQUISITION_LINE
CREATE TABLE MATERIAL_REQUISITION_LINE (
    mrf_id                     VARCHAR2(15) NOT NULL,
    line_no                    NUMBER(10) NOT NULL,
    material_id                VARCHAR2(15) NOT NULL,
    quantity_requested         NUMBER(10,2) NOT NULL,
    PRIMARY KEY (mrf_id,line_no),
    CONSTRAINT fk_mrfl_material FOREIGN KEY (material_id) REFERENCES RAW_MATERIAL (material_id),
    CONSTRAINT fk_mrfl_mrf FOREIGN KEY (mrf_id) REFERENCES MATERIAL_REQUISITION (mrf_id),
    CONSTRAINT chk_mrfl_qty CHECK (quantity_requested > 0)
);

-- 17. PURCHASE_REQUISITION
CREATE TABLE PURCHASE_REQUISITION (
    pr_id                      VARCHAR2(15) NOT NULL,
    so_id                      VARCHAR2(15),
    requested_by               VARCHAR2(10) NOT NULL,
    approved_by                VARCHAR2(10),
    request_date               DATE NOT NULL,
    required_by_date           DATE NOT NULL,
    pr_status                  VARCHAR2(15) NOT NULL,
    PRIMARY KEY (pr_id),
    CONSTRAINT fk_pr_approved_by FOREIGN KEY (approved_by) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_pr_requested_by FOREIGN KEY (requested_by) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_pr_so FOREIGN KEY (so_id) REFERENCES SALES_ORDER (so_id),
    CONSTRAINT chk_pr_dates CHECK (required_by_date >= request_date),
    CONSTRAINT chk_pr_status CHECK (pr_status IN ('PENDING','APPROVED','PO_CREATED','REJECTED'))
);

-- 18. PURCHASE_REQUISITION_LINE
CREATE TABLE PURCHASE_REQUISITION_LINE (
    pr_id                      VARCHAR2(15) NOT NULL,
    line_no                    NUMBER(10) NOT NULL,
    material_id                VARCHAR2(15) NOT NULL,
    quantity_requested         NUMBER(10,2) NOT NULL,
    PRIMARY KEY (pr_id,line_no),
    CONSTRAINT fk_prl_material FOREIGN KEY (material_id) REFERENCES RAW_MATERIAL (material_id),
    CONSTRAINT fk_prl_pr FOREIGN KEY (pr_id) REFERENCES PURCHASE_REQUISITION (pr_id),
    CONSTRAINT chk_prl_qty CHECK (quantity_requested > 0)
);

-- 19. ACCOUNTS_RECEIVABLE_INVOICE
CREATE TABLE ACCOUNTS_RECEIVABLE_INVOICE (
    ar_invoice_id              VARCHAR2(15) NOT NULL,
    so_id                      VARCHAR2(15) NOT NULL,
    do_id                      VARCHAR2(15) NOT NULL,
    accountant_id              VARCHAR2(10) NOT NULL,
    invoice_date               DATE NOT NULL,
    total_billed               NUMBER(12,2) NOT NULL,
    payment_status             VARCHAR2(15) NOT NULL,
    due_date                   DATE NOT NULL,
    PRIMARY KEY (ar_invoice_id),
    CONSTRAINT uk_ar_do UNIQUE (do_id),
    CONSTRAINT fk_ar_accountant FOREIGN KEY (accountant_id) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_ar_do FOREIGN KEY (do_id) REFERENCES DELIVERY_ORDER (do_id),
    CONSTRAINT fk_ar_so FOREIGN KEY (so_id) REFERENCES SALES_ORDER (so_id),
    CONSTRAINT chk_ar_billed CHECK (total_billed > 0),
    CONSTRAINT chk_ar_status CHECK (payment_status IN ('UNPAID','PARTIAL','SETTLED')),
    CONSTRAINT chk_ar_due_date CHECK (due_date >= invoice_date)
);

-- 20. ADDITIONAL_MATERIAL_REQUISITION
CREATE TABLE ADDITIONAL_MATERIAL_REQUISITION (
    amr_id                     VARCHAR2(15) NOT NULL,
    mo_id                      VARCHAR2(15) NOT NULL,
    material_id                VARCHAR2(15) NOT NULL,
    requested_by               VARCHAR2(10) NOT NULL,
    approved_by                VARCHAR2(10),
    quantity_requested         NUMBER(10,2) NOT NULL,
    scrap_reason               VARCHAR2(255) NOT NULL,
    request_date               DATE NOT NULL,
    amr_status                 VARCHAR2(15) NOT NULL,
    PRIMARY KEY (amr_id),
    CONSTRAINT fk_amr_approved_by FOREIGN KEY (approved_by) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_amr_material FOREIGN KEY (material_id) REFERENCES RAW_MATERIAL (material_id),
    CONSTRAINT fk_amr_mo FOREIGN KEY (mo_id) REFERENCES MANUFACTURING_ORDER (mo_id),
    CONSTRAINT fk_amr_requested_by FOREIGN KEY (requested_by) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT chk_amr_qty CHECK (quantity_requested > 0),
    CONSTRAINT chk_amr_status CHECK (amr_status IN ('PENDING','APPROVED','ISSUED','REJECTED'))
);

-- 21. BOM_DETAIL
CREATE TABLE BOM_DETAIL (
    bom_id                     VARCHAR2(15) NOT NULL,
    material_id                VARCHAR2(15) NOT NULL,
    quantity_required          NUMBER(10,3) NOT NULL,
    scrap_allowance_pct        NUMBER(5,2) DEFAULT 0.00 NOT NULL,
    PRIMARY KEY (bom_id,material_id),
    CONSTRAINT fk_bomdet_header FOREIGN KEY (bom_id) REFERENCES BOM_HEADER (bom_id),
    CONSTRAINT fk_bomdet_material FOREIGN KEY (material_id) REFERENCES RAW_MATERIAL (material_id),
    CONSTRAINT chk_bomdet_qty CHECK (quantity_required > 0),
    CONSTRAINT chk_bomdet_scrap CHECK (scrap_allowance_pct >= 0)
);

-- 22. FQC_INSPECTION
CREATE TABLE FQC_INSPECTION (
    fqc_id                     VARCHAR2(15) NOT NULL,
    mo_id                      VARCHAR2(15) NOT NULL,
    inspector_id               VARCHAR2(10) NOT NULL,
    inspection_date            DATE NOT NULL,
    batch_lot_number           VARCHAR2(30) NOT NULL,
    units_passed               NUMBER(10) NOT NULL,
    units_failed               NUMBER(10) NOT NULL,
    result_status              VARCHAR2(20) NOT NULL,
    PRIMARY KEY (fqc_id),
    CONSTRAINT fk_fqc_inspector FOREIGN KEY (inspector_id) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_fqc_mo FOREIGN KEY (mo_id) REFERENCES MANUFACTURING_ORDER (mo_id),
    CONSTRAINT chk_fqc_passed CHECK (units_passed >= 0),
    CONSTRAINT chk_fqc_failed CHECK (units_failed >= 0),
    CONSTRAINT chk_fqc_status CHECK (result_status IN ('PASSED','REWORK_REQUIRED','SCRAPPED'))
);

-- 23. PURCHASE_ORDER
CREATE TABLE PURCHASE_ORDER (
    po_id                      VARCHAR2(15) NOT NULL,
    pr_id                      VARCHAR2(15) NOT NULL,
    supplier_id                VARCHAR2(12) NOT NULL,
    buyer_id                   VARCHAR2(10) NOT NULL,
    po_date                    DATE NOT NULL,
    expected_delivery_date     DATE NOT NULL,
    total_cost                 NUMBER(12,2) NOT NULL,
    po_status                  VARCHAR2(20) NOT NULL,
    PRIMARY KEY (po_id),
    CONSTRAINT fk_po_buyer FOREIGN KEY (buyer_id) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_po_pr FOREIGN KEY (pr_id) REFERENCES PURCHASE_REQUISITION (pr_id),
    CONSTRAINT fk_po_supplier FOREIGN KEY (supplier_id) REFERENCES SUPPLIER (supplier_id),
    CONSTRAINT chk_po_dates CHECK (expected_delivery_date >= po_date),
    CONSTRAINT chk_po_total_cost CHECK (total_cost >= 0),
    CONSTRAINT chk_po_status CHECK (po_status IN ('ISSUED','IN_INSPECTION','PARTIALLY_RECEIVED','CLOSED','REJECTED','CANCELLED'))
);

-- 24. PURCHASE_ORDER_LINE
CREATE TABLE PURCHASE_ORDER_LINE (
    po_id                      VARCHAR2(15) NOT NULL,
    line_no                    NUMBER(10) NOT NULL,
    material_id                VARCHAR2(15) NOT NULL,
    quantity_ordered           NUMBER(10,2) NOT NULL,
    unit_purchase_cost         NUMBER(10,2) NOT NULL,
    line_total                 NUMBER(12,2) NOT NULL,
    PRIMARY KEY (po_id,line_no),
    CONSTRAINT fk_pol_material FOREIGN KEY (material_id) REFERENCES RAW_MATERIAL (material_id),
    CONSTRAINT fk_pol_po FOREIGN KEY (po_id) REFERENCES PURCHASE_ORDER (po_id),
    CONSTRAINT chk_pol_qty CHECK (quantity_ordered > 0),
    CONSTRAINT chk_pol_unit_cost CHECK (unit_purchase_cost >= 0),
    CONSTRAINT chk_pol_line_total CHECK (line_total >= 0)
);

-- 25. RAW_MATERIAL_OUTBOUND
CREATE TABLE RAW_MATERIAL_OUTBOUND (
    rm_out_id                  VARCHAR2(15) NOT NULL,
    source_type                VARCHAR2(10) NOT NULL,
    mrf_id                     VARCHAR2(15),
    amr_id                     VARCHAR2(15),
    emr_id                     VARCHAR2(15),
    warehouse_pic_id           VARCHAR2(10) NOT NULL,
    received_by_id             VARCHAR2(10) NOT NULL,
    outbound_date              DATE NOT NULL,
    PRIMARY KEY (rm_out_id),
    CONSTRAINT uk_rmout_mrf UNIQUE (mrf_id),
    CONSTRAINT uk_rmout_amr UNIQUE (amr_id),
    CONSTRAINT uk_rmout_emr UNIQUE (emr_id),
    CONSTRAINT fk_rmout_amr FOREIGN KEY (amr_id) REFERENCES ADDITIONAL_MATERIAL_REQUISITION (amr_id),
    CONSTRAINT fk_rmout_emr FOREIGN KEY (emr_id) REFERENCES ENGINEERING_MATERIAL_REQUEST (emr_id),
    CONSTRAINT fk_rmout_mrf FOREIGN KEY (mrf_id) REFERENCES MATERIAL_REQUISITION (mrf_id),
    CONSTRAINT fk_rmout_pic FOREIGN KEY (warehouse_pic_id) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_rmout_received_by FOREIGN KEY (received_by_id) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT chk_rmout_source CHECK (source_type IN ('MRF','AMR','EMR')),
    CONSTRAINT chk_rmout_arc CHECK (source_type = 'MRF' AND mrf_id IS NOT NULL AND amr_id IS NULL AND emr_id IS NULL OR source_type = 'AMR' AND amr_id IS NOT NULL AND mrf_id IS NULL AND emr_id IS NULL OR source_type = 'EMR' AND emr_id IS NOT NULL AND mrf_id IS NULL AND amr_id IS NULL)
);

-- 26. FINISHED_GOODS_INBOUND
CREATE TABLE FINISHED_GOODS_INBOUND (
    fg_in_id                   VARCHAR2(15) NOT NULL,
    mo_id                      VARCHAR2(15) NOT NULL,
    fqc_id                     VARCHAR2(15) NOT NULL,
    warehouse_pic_id           VARCHAR2(10) NOT NULL,
    delivered_by_id            VARCHAR2(10) NOT NULL,
    inbound_date               DATE NOT NULL,
    PRIMARY KEY (fg_in_id),
    CONSTRAINT uk_fgin_fqc UNIQUE (fqc_id),
    CONSTRAINT fk_fgin_delivered_by FOREIGN KEY (delivered_by_id) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_fgin_fqc FOREIGN KEY (fqc_id) REFERENCES FQC_INSPECTION (fqc_id),
    CONSTRAINT fk_fgin_mo FOREIGN KEY (mo_id) REFERENCES MANUFACTURING_ORDER (mo_id),
    CONSTRAINT fk_fgin_pic FOREIGN KEY (warehouse_pic_id) REFERENCES EMPLOYEE (emp_id)
);

-- 27. GOODS_RECEIPT_NOTE
CREATE TABLE GOODS_RECEIPT_NOTE (
    grn_id                     VARCHAR2(15) NOT NULL,
    po_id                      VARCHAR2(15) NOT NULL,
    received_by                VARCHAR2(10) NOT NULL,
    receipt_date               DATE NOT NULL,
    supplier_do_no             VARCHAR2(30) NOT NULL,
    storage_zone               VARCHAR2(30) NOT NULL,
    PRIMARY KEY (grn_id),
    CONSTRAINT fk_grn_po FOREIGN KEY (po_id) REFERENCES PURCHASE_ORDER (po_id),
    CONSTRAINT fk_grn_received_by FOREIGN KEY (received_by) REFERENCES EMPLOYEE (emp_id)
);

-- 28. IQC_INSPECTION
CREATE TABLE IQC_INSPECTION (
    iqc_id                     VARCHAR2(15) NOT NULL,
    po_id                      VARCHAR2(15) NOT NULL,
    po_line_no                 NUMBER(10) NOT NULL,
    inspector_id               VARCHAR2(10) NOT NULL,
    inspection_date            DATE NOT NULL,
    sample_size_inspected      NUMBER(10) NOT NULL,
    defects_found              NUMBER(10) NOT NULL,
    overall_result             VARCHAR2(20) NOT NULL,
    remarks                    VARCHAR2(255),
    PRIMARY KEY (iqc_id),
    CONSTRAINT uk_iqc_po_line UNIQUE (po_id,po_line_no),
    CONSTRAINT fk_iqc_inspector FOREIGN KEY (inspector_id) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_iqc_po_line FOREIGN KEY (po_id, po_line_no) REFERENCES PURCHASE_ORDER_LINE (po_id, line_no),
    CONSTRAINT chk_iqc_sample CHECK (sample_size_inspected > 0),
    CONSTRAINT chk_iqc_defects CHECK (defects_found >= 0 AND defects_found <= sample_size_inspected),
    CONSTRAINT chk_iqc_result CHECK (overall_result IN ('PASS','REJECT','CONDITIONAL_PASS'))
);

-- 29. RAW_MATERIAL_INBOUND
CREATE TABLE RAW_MATERIAL_INBOUND (
    rm_in_id                   VARCHAR2(15) NOT NULL,
    grn_id                     VARCHAR2(15) NOT NULL,
    warehouse_pic_id           VARCHAR2(10) NOT NULL,
    inbound_date               DATE NOT NULL,
    remarks                    VARCHAR2(255),
    PRIMARY KEY (rm_in_id),
    CONSTRAINT fk_rmin_grn FOREIGN KEY (grn_id) REFERENCES GOODS_RECEIPT_NOTE (grn_id),
    CONSTRAINT fk_rmin_pic FOREIGN KEY (warehouse_pic_id) REFERENCES EMPLOYEE (emp_id)
);

-- 30. ACCOUNTS_PAYABLE_VOUCHER
CREATE TABLE ACCOUNTS_PAYABLE_VOUCHER (
    ap_voucher_id              VARCHAR2(15) NOT NULL,
    po_id                      VARCHAR2(15) NOT NULL,
    grn_id                     VARCHAR2(15) NOT NULL,
    approved_by                VARCHAR2(10) NOT NULL,
    supplier_invoice_no        VARCHAR2(30) NOT NULL,
    invoice_amount             NUMBER(12,2) NOT NULL,
    payment_status             VARCHAR2(15) NOT NULL,
    payment_due_date           DATE NOT NULL,
    PRIMARY KEY (ap_voucher_id),
    CONSTRAINT uk_ap_grn UNIQUE (grn_id),
    CONSTRAINT fk_ap_approver FOREIGN KEY (approved_by) REFERENCES EMPLOYEE (emp_id),
    CONSTRAINT fk_ap_grn FOREIGN KEY (grn_id) REFERENCES GOODS_RECEIPT_NOTE (grn_id),
    CONSTRAINT fk_ap_po FOREIGN KEY (po_id) REFERENCES PURCHASE_ORDER (po_id),
    CONSTRAINT chk_ap_amount CHECK (invoice_amount > 0),
    CONSTRAINT chk_ap_status CHECK (payment_status IN ('PENDING','PAID','HOLD'))
);

-- 31. GOODS_RECEIPT_NOTE_LINE
CREATE TABLE GOODS_RECEIPT_NOTE_LINE (
    grn_id                     VARCHAR2(15) NOT NULL,
    line_no                    NUMBER(10) NOT NULL,
    material_id                VARCHAR2(15) NOT NULL,
    iqc_id                     VARCHAR2(15) NOT NULL,
    quantity_received          NUMBER(10,2) NOT NULL,
    quantity_rejected          NUMBER(10,2) NOT NULL,
    PRIMARY KEY (grn_id,line_no),
    CONSTRAINT uk_grnl_iqc UNIQUE (iqc_id),
    CONSTRAINT fk_grnl_grn FOREIGN KEY (grn_id) REFERENCES GOODS_RECEIPT_NOTE (grn_id),
    CONSTRAINT fk_grnl_iqc FOREIGN KEY (iqc_id) REFERENCES IQC_INSPECTION (iqc_id),
    CONSTRAINT fk_grnl_material FOREIGN KEY (material_id) REFERENCES RAW_MATERIAL (material_id),
    CONSTRAINT chk_grnl_qty_rec CHECK (quantity_received > 0),
    CONSTRAINT chk_grnl_qty_rej CHECK (quantity_rejected >= 0)
);

-- 32. INVENTORY
CREATE TABLE INVENTORY (
    inventory_id               VARCHAR2(15) NOT NULL,
    lot_number                 VARCHAR2(30) NOT NULL,
    item_type                  VARCHAR2(20) NOT NULL,
    material_id                VARCHAR2(15),
    product_id                 VARCHAR2(15),
    rm_in_id                   VARCHAR2(15),
    fg_in_id                   VARCHAR2(15),
    storage_location           VARCHAR2(40) NOT NULL,
    bin_location               VARCHAR2(20) NOT NULL,
    initial_quantity           NUMBER(10,2) NOT NULL,
    remaining_quantity         NUMBER(10,2) NOT NULL,
    inbound_date               DATE NOT NULL,
    PRIMARY KEY (inventory_id),
    CONSTRAINT uk_inv_lot UNIQUE (lot_number),
    CONSTRAINT fk_inv_fgin FOREIGN KEY (fg_in_id) REFERENCES FINISHED_GOODS_INBOUND (fg_in_id),
    CONSTRAINT fk_inv_material FOREIGN KEY (material_id) REFERENCES RAW_MATERIAL (material_id),
    CONSTRAINT fk_inv_product FOREIGN KEY (product_id) REFERENCES PRODUCT (product_id),
    CONSTRAINT fk_inv_rmin FOREIGN KEY (rm_in_id) REFERENCES RAW_MATERIAL_INBOUND (rm_in_id),
    CONSTRAINT chk_inv_type CHECK (item_type IN ('RAW_MATERIAL','FINISHED_GOODS')),
    CONSTRAINT chk_inv_init_qty CHECK (initial_quantity > 0),
    CONSTRAINT chk_inv_rem_qty CHECK (remaining_quantity >= 0 AND remaining_quantity <= initial_quantity),
    CONSTRAINT chk_inv_subtype CHECK (item_type = 'RAW_MATERIAL' AND material_id IS NOT NULL AND rm_in_id IS NOT NULL AND product_id IS NULL AND fg_in_id IS NULL OR item_type = 'FINISHED_GOODS' AND product_id IS NOT NULL AND fg_in_id IS NOT NULL AND material_id IS NULL AND rm_in_id IS NULL)
);

-- 33. MATERIAL_OUTBOUND_DETAIL
CREATE TABLE MATERIAL_OUTBOUND_DETAIL (
    rm_out_id                  VARCHAR2(15) NOT NULL,
    inventory_id               VARCHAR2(15) NOT NULL,
    quantity_issued            NUMBER(10,2) NOT NULL,
    PRIMARY KEY (rm_out_id,inventory_id),
    CONSTRAINT fk_mod_inv FOREIGN KEY (inventory_id) REFERENCES INVENTORY (inventory_id),
    CONSTRAINT fk_mod_rmout FOREIGN KEY (rm_out_id) REFERENCES RAW_MATERIAL_OUTBOUND (rm_out_id),
    CONSTRAINT chk_mod_qty CHECK (quantity_issued > 0)
);

-- 34. DELIVERY_ORDER_LINE
CREATE TABLE DELIVERY_ORDER_LINE (
    do_id                      VARCHAR2(15) NOT NULL,
    line_no                    NUMBER(10) NOT NULL,
    inventory_id               VARCHAR2(15) NOT NULL,
    quantity_shipped           NUMBER(10) NOT NULL,
    PRIMARY KEY (do_id,line_no),
    CONSTRAINT fk_dol_do FOREIGN KEY (do_id) REFERENCES DELIVERY_ORDER (do_id),
    CONSTRAINT fk_dol_inv FOREIGN KEY (inventory_id) REFERENCES INVENTORY (inventory_id),
    CONSTRAINT chk_dol_qty CHECK (quantity_shipped > 0)
);

-- 35. FINISHED_GOODS_OUTBOUND_DETAIL
CREATE TABLE FINISHED_GOODS_OUTBOUND_DETAIL (
    fg_out_id                  VARCHAR2(15) NOT NULL,
    inventory_id               VARCHAR2(15) NOT NULL,
    quantity_issued            NUMBER(10) NOT NULL,
    PRIMARY KEY (fg_out_id,inventory_id),
    CONSTRAINT fk_fgod_fgout FOREIGN KEY (fg_out_id) REFERENCES FINISHED_GOODS_OUTBOUND (fg_out_id),
    CONSTRAINT fk_fgod_inv FOREIGN KEY (inventory_id) REFERENCES INVENTORY (inventory_id),
    CONSTRAINT chk_fgod_qty CHECK (quantity_issued > 0)
);

-- =============================================================================
-- PART 2: DATA INSERTION (DML) — EXISTING RECORDS IN TOPOLOGICAL ORDER
-- =============================================================================

-- Data for CUSTOMER (1 row)
INSERT INTO CUSTOMER (customer_id, company_name, contact_person, contact_email, phone_no, billing_address, shipping_address, credit_terms) VALUES ('CUST-001', 'RapidKL Sdn Bhd', 'Ahmad', 'procurement@rapidkl.com', '+60-163242223', 'No1, Jalan 17', 'No1, Jalan 17', 'NET 30');

-- Data for DEPARTMENT (10 rows)
INSERT INTO DEPARTMENT (dept_id, dept_name, location) VALUES ('DEPT-En', 'Engineering', 'Block Engineering');
INSERT INTO DEPARTMENT (dept_id, dept_name, location) VALUES ('DEPT-Fin', 'Finance', 'Office Finance');
INSERT INTO DEPARTMENT (dept_id, dept_name, location) VALUES ('DEPT-HR', 'HR', 'Office A');
INSERT INTO DEPARTMENT (dept_id, dept_name, location) VALUES ('DEPT-Logis', 'Logistics', 'Office Logistics');
INSERT INTO DEPARTMENT (dept_id, dept_name, location) VALUES ('DEPT-PMC', 'PMC-Production Material Planning', 'Factory A');
INSERT INTO DEPARTMENT (dept_id, dept_name, location) VALUES ('DEPT-PROD', 'Production', 'Factory A');
INSERT INTO DEPARTMENT (dept_id, dept_name, location) VALUES ('DEPT-Purc', 'Purchasing', 'Office C');
INSERT INTO DEPARTMENT (dept_id, dept_name, location) VALUES ('DEPT-QC', 'QA/QC', 'Block Quality');
INSERT INTO DEPARTMENT (dept_id, dept_name, location) VALUES ('DEPT-Sales', 'Sales', 'Office B');
INSERT INTO DEPARTMENT (dept_id, dept_name, location) VALUES ('DEPT-WH', 'Warehouse', 'Warehouse A');

-- Data for EMPLOYEE (10 rows)
INSERT INTO EMPLOYEE (emp_id, dept_id, first_name, last_name, job_title, email, phone_no, hire_date, employment_status) VALUES ('EMP-001', 'DEPT-HR', 'Wei Ming', 'Tan', 'HR Supervisor', 'weiming.tan@mingshang.com', '+60-123123123', TO_DATE('2026-12-12', 'YYYY-MM-DD'), 'ACTIVE');
INSERT INTO EMPLOYEE (emp_id, dept_id, first_name, last_name, job_title, email, phone_no, hire_date, employment_status) VALUES ('EMP-002', 'DEPT-Sales', 'June', 'Yu', 'Sales Manager', 'june@mingshang.com', NULL, TO_DATE('2026-12-09', 'YYYY-MM-DD'), 'ACTIVE');
INSERT INTO EMPLOYEE (emp_id, dept_id, first_name, last_name, job_title, email, phone_no, hire_date, employment_status) VALUES ('EMP-003', 'DEPT-En', 'Jonny', 'Lo', 'Senior Engineer', 'jonny@mingshang.com', NULL, TO_DATE('2026-12-03', 'YYYY-MM-DD'), 'ACTIVE');
INSERT INTO EMPLOYEE (emp_id, dept_id, first_name, last_name, job_title, email, phone_no, hire_date, employment_status) VALUES ('EMP-004', 'DEPT-PMC', 'Lucious', 'U', 'PMC Manager', 'lucious.u@mingshang.com', NULL, TO_DATE('2026-12-03', 'YYYY-MM-DD'), 'ACTIVE');
INSERT INTO EMPLOYEE (emp_id, dept_id, first_name, last_name, job_title, email, phone_no, hire_date, employment_status) VALUES ('EMP-005', 'DEPT-QC', 'Marattham', 'Ulanus', 'QC Manager', 'marattham.u@mingshang.com', NULL, TO_DATE('2026-12-03', 'YYYY-MM-DD'), 'ACTIVE');
INSERT INTO EMPLOYEE (emp_id, dept_id, first_name, last_name, job_title, email, phone_no, hire_date, employment_status) VALUES ('EMP-006', 'DEPT-WH', 'Lisa', 'Su', 'Warehouse Manager', 'lisaS@mingshang.com', NULL, TO_DATE('2026-12-02', 'YYYY-MM-DD'), 'ACTIVE');
INSERT INTO EMPLOYEE (emp_id, dept_id, first_name, last_name, job_title, email, phone_no, hire_date, employment_status) VALUES ('EMP-007', 'DEPT-PROD', 'Chee Wee', 'Lim', 'Production Manager', 'cheewee@mingshang.com', NULL, TO_DATE('2026-12-02', 'YYYY-MM-DD'), 'ACTIVE');
INSERT INTO EMPLOYEE (emp_id, dept_id, first_name, last_name, job_title, email, phone_no, hire_date, employment_status) VALUES ('EMP-008', 'DEPT-Logis', 'Joseph', 'Ling', 'Logistics Manager', 'joseph@mingshang.com', NULL, TO_DATE('2026-12-02', 'YYYY-MM-DD'), 'ACTIVE');
INSERT INTO EMPLOYEE (emp_id, dept_id, first_name, last_name, job_title, email, phone_no, hire_date, employment_status) VALUES ('EMP-009', 'DEPT-Fin', 'Hui Xin', 'Wang', 'Finance Manager', 'huixin@mingshang.com', NULL, TO_DATE('2026-12-01', 'YYYY-MM-DD'), 'ACTIVE');
INSERT INTO EMPLOYEE (emp_id, dept_id, first_name, last_name, job_title, email, phone_no, hire_date, employment_status) VALUES ('EMP-010', 'DEPT-Purc', 'Ting Ting', 'Lee', 'Purchasing Manager', 'tt.lee@mingshang.com', NULL, TO_DATE('2026-12-01', 'YYYY-MM-DD'), 'ACTIVE');

-- Data for PRODUCT (3 rows)
INSERT INTO PRODUCT (product_id, product_name, category, description, unit_price, product_status) VALUES ('PRD-360CAM-001', '360 Surround Camera', '360 Camera', 'Camera', 1000.00, 'ACTIVE');
INSERT INTO PRODUCT (product_id, product_name, category, description, unit_price, product_status) VALUES ('PRD-360CAM-002', '360 Surround Camera type-2', '360 Camera', 'Camera', 1500.00, 'ACTIVE');
INSERT INTO PRODUCT (product_id, product_name, category, description, unit_price, product_status) VALUES ('PRD-360CAM-003', '360 Surround Camera type-3', '360 Camera', 'Camera', 2000.00, 'ACTIVE');

-- Data for RAW_MATERIAL (9 rows)
INSERT INTO RAW_MATERIAL (material_id, material_name, material_type, unit_of_measure, unit_cost, reorder_level) VALUES ('MAT-CASE-001', 'Case Type-1', 'Casing', 'PCS', 60.00, 200.00);
INSERT INTO RAW_MATERIAL (material_id, material_name, material_type, unit_of_measure, unit_cost, reorder_level) VALUES ('MAT-CASE-002', 'Case Type-2', 'Casing', 'PCS', 60.00, 200.00);
INSERT INTO RAW_MATERIAL (material_id, material_name, material_type, unit_of_measure, unit_cost, reorder_level) VALUES ('MAT-CASE-003', 'Case Type-3', 'Casing', 'PCS', 60.00, 200.00);
INSERT INTO RAW_MATERIAL (material_id, material_name, material_type, unit_of_measure, unit_cost, reorder_level) VALUES ('MAT-CMOS-001', 'SONY IMX327', 'Camera Sensor', 'PCS', 50.00, 500.00);
INSERT INTO RAW_MATERIAL (material_id, material_name, material_type, unit_of_measure, unit_cost, reorder_level) VALUES ('MAT-CMOS-002', 'SONY IMX390', 'Camera Sensor', 'PCS', 50.00, 500.00);
INSERT INTO RAW_MATERIAL (material_id, material_name, material_type, unit_of_measure, unit_cost, reorder_level) VALUES ('MAT-CMOS-003', 'SONY IMX450', 'Camera Sensor', 'PCS', 50.00, 500.00);
INSERT INTO RAW_MATERIAL (material_id, material_name, material_type, unit_of_measure, unit_cost, reorder_level) VALUES ('MAT-WIRE-001', 'Copper Wire', 'WIRE', 'meter', 15.00, 1000.00);
INSERT INTO RAW_MATERIAL (material_id, material_name, material_type, unit_of_measure, unit_cost, reorder_level) VALUES ('MAT-WIRE-002', 'Copper Wire 2ohm', 'WIRE', 'meter', 12.50, 1000.00);
INSERT INTO RAW_MATERIAL (material_id, material_name, material_type, unit_of_measure, unit_cost, reorder_level) VALUES ('MAT-WIRE-003', 'Copper Wire 10ohm', 'WIRE', 'meter', 14.50, 1000.00);

-- Data for SALES_ORDER (2 rows)
INSERT INTO SALES_ORDER (so_id, customer_id, sales_rep_id, order_date, promised_delivery_date, total_amount, order_status) VALUES ('SO-2026-1212', 'CUST-001', 'EMP-002', TO_DATE('2026-12-01', 'YYYY-MM-DD'), TO_DATE('2026-12-31', 'YYYY-MM-DD'), 167000.00, 'CONFIRMED');
INSERT INTO SALES_ORDER (so_id, customer_id, sales_rep_id, order_date, promised_delivery_date, total_amount, order_status) VALUES ('SO-2026-1212-1', 'CUST-001', 'EMP-002', TO_DATE('2026-12-03', 'YYYY-MM-DD'), TO_DATE('2026-12-31', 'YYYY-MM-DD'), 50000.00, 'CONFIRMED');

-- Data for SALES_ORDER_LINE (4 rows)
INSERT INTO SALES_ORDER_LINE (so_id, line_no, product_id, quantity_ordered, unit_selling_price, subtotal) VALUES ('SO-2026-1212', 1, 'PRD-360CAM-001', 50, 2000.00, 100000.00);
INSERT INTO SALES_ORDER_LINE (so_id, line_no, product_id, quantity_ordered, unit_selling_price, subtotal) VALUES ('SO-2026-1212', 2, 'PRD-360CAM-002', 20, 1750.00, 35000.00);
INSERT INTO SALES_ORDER_LINE (so_id, line_no, product_id, quantity_ordered, unit_selling_price, subtotal) VALUES ('SO-2026-1212', 3, 'PRD-360CAM-003', 10, 3200.00, 32000.00);
INSERT INTO SALES_ORDER_LINE (so_id, line_no, product_id, quantity_ordered, unit_selling_price, subtotal) VALUES ('SO-2026-1212-1', 1, 'PRD-360CAM-001', 20, 2000.00, 20000.00);

-- Data for SUPPLIER (1 row)
INSERT INTO SUPPLIER (supplier_id, supplier_name, contact_person, contact_email, phone_no, office_address, payment_terms, lead_time) VALUES ('SUP-WIRE-001', 'Finecables', 'Kenji', 'fc@finecable.com', '+601781312313', 'Malaysia', 'NET 30', 15);

-- Data for BOM_HEADER (3 rows)
INSERT INTO BOM_HEADER (bom_id, product_id, created_by, revision_no, effective_date, is_active) VALUES ('BOM-360CAM-001', 'PRD-360CAM-001', 'EMP-003', 'V1.0', TO_DATE('2026-12-10', 'YYYY-MM-DD'), 'Y');
INSERT INTO BOM_HEADER (bom_id, product_id, created_by, revision_no, effective_date, is_active) VALUES ('BOM-360CAM-002', 'PRD-360CAM-002', 'EMP-003', 'V1.0', TO_DATE('2026-12-10', 'YYYY-MM-DD'), 'Y');
INSERT INTO BOM_HEADER (bom_id, product_id, created_by, revision_no, effective_date, is_active) VALUES ('BOM-360CAM-003', 'PRD-360CAM-003', 'EMP-003', 'V1.0', TO_DATE('2026-12-10', 'YYYY-MM-DD'), 'Y');

-- Data for MANUFACTURING_ORDER (1 row)
INSERT INTO MANUFACTURING_ORDER (mo_id, so_id, product_id, bom_id, planner_id, planned_quantity, completed_quantity, scheduled_start_date, scheduled_end_date, mo_status) VALUES ('MO-2026-1212', 'SO-2026-1212', 'PRD-360CAM-001', 'BOM-360CAM-001', 'EMP-004', 1000, 0, TO_DATE('2026-12-14', 'YYYY-MM-DD'), TO_DATE('2026-12-27', 'YYYY-MM-DD'), 'RELEASED');

-- Data for MATERIAL_REQUISITION (1 row)
INSERT INTO MATERIAL_REQUISITION (mrf_id, mo_id, issued_by, received_by, issue_date, mrf_status) VALUES ('MRF-2026-1212', 'MO-2026-1212', 'EMP-004', 'EMP-007', TO_DATE('2026-12-14', 'YYYY-MM-DD'), 'REQUESTED');

-- Data for PURCHASE_REQUISITION (1 row)
INSERT INTO PURCHASE_REQUISITION (pr_id, so_id, requested_by, approved_by, request_date, required_by_date, pr_status) VALUES ('PR-2026-001', 'SO-2026-1212', 'EMP-004', 'EMP-004', TO_DATE('2026-12-12', 'YYYY-MM-DD'), TO_DATE('2026-12-22', 'YYYY-MM-DD'), 'APPROVED');

-- Data for PURCHASE_REQUISITION_LINE (9 rows)
INSERT INTO PURCHASE_REQUISITION_LINE (pr_id, line_no, material_id, quantity_requested) VALUES ('PR-2026-001', 1, 'MAT-CASE-001', 5000.00);
INSERT INTO PURCHASE_REQUISITION_LINE (pr_id, line_no, material_id, quantity_requested) VALUES ('PR-2026-001', 2, 'MAT-CASE-002', 5000.00);
INSERT INTO PURCHASE_REQUISITION_LINE (pr_id, line_no, material_id, quantity_requested) VALUES ('PR-2026-001', 3, 'MAT-CASE-003', 5000.00);
INSERT INTO PURCHASE_REQUISITION_LINE (pr_id, line_no, material_id, quantity_requested) VALUES ('PR-2026-001', 4, 'MAT-CMOS-001', 2000.00);
INSERT INTO PURCHASE_REQUISITION_LINE (pr_id, line_no, material_id, quantity_requested) VALUES ('PR-2026-001', 5, 'MAT-CMOS-002', 2000.00);
INSERT INTO PURCHASE_REQUISITION_LINE (pr_id, line_no, material_id, quantity_requested) VALUES ('PR-2026-001', 6, 'MAT-CMOS-003', 2000.00);
INSERT INTO PURCHASE_REQUISITION_LINE (pr_id, line_no, material_id, quantity_requested) VALUES ('PR-2026-001', 7, 'MAT-WIRE-001', 2000.00);
INSERT INTO PURCHASE_REQUISITION_LINE (pr_id, line_no, material_id, quantity_requested) VALUES ('PR-2026-001', 8, 'MAT-WIRE-002', 1500.00);
INSERT INTO PURCHASE_REQUISITION_LINE (pr_id, line_no, material_id, quantity_requested) VALUES ('PR-2026-001', 9, 'MAT-WIRE-003', 3200.00);

-- Data for BOM_DETAIL (9 rows)
INSERT INTO BOM_DETAIL (bom_id, material_id, quantity_required, scrap_allowance_pct) VALUES ('BOM-360CAM-001', 'MAT-CASE-001', 1.000, 0.00);
INSERT INTO BOM_DETAIL (bom_id, material_id, quantity_required, scrap_allowance_pct) VALUES ('BOM-360CAM-001', 'MAT-CMOS-001', 1.000, 0.00);
INSERT INTO BOM_DETAIL (bom_id, material_id, quantity_required, scrap_allowance_pct) VALUES ('BOM-360CAM-001', 'MAT-WIRE-001', 1.000, 0.00);
INSERT INTO BOM_DETAIL (bom_id, material_id, quantity_required, scrap_allowance_pct) VALUES ('BOM-360CAM-002', 'MAT-CASE-002', 1.000, 0.00);
INSERT INTO BOM_DETAIL (bom_id, material_id, quantity_required, scrap_allowance_pct) VALUES ('BOM-360CAM-002', 'MAT-CMOS-002', 1.000, 0.00);
INSERT INTO BOM_DETAIL (bom_id, material_id, quantity_required, scrap_allowance_pct) VALUES ('BOM-360CAM-002', 'MAT-WIRE-002', 1.000, 0.00);
INSERT INTO BOM_DETAIL (bom_id, material_id, quantity_required, scrap_allowance_pct) VALUES ('BOM-360CAM-003', 'MAT-CASE-003', 1.000, 0.00);
INSERT INTO BOM_DETAIL (bom_id, material_id, quantity_required, scrap_allowance_pct) VALUES ('BOM-360CAM-003', 'MAT-CMOS-003', 1.000, 0.00);
INSERT INTO BOM_DETAIL (bom_id, material_id, quantity_required, scrap_allowance_pct) VALUES ('BOM-360CAM-003', 'MAT-WIRE-003', 1.000, 0.00);

-- Data for PURCHASE_ORDER (1 row)
INSERT INTO PURCHASE_ORDER (po_id, pr_id, supplier_id, buyer_id, po_date, expected_delivery_date, total_cost, po_status) VALUES ('PO-2026-001', 'PR-2026-001', 'SUP-WIRE-001', 'EMP-010', TO_DATE('2026-12-12', 'YYYY-MM-DD'), TO_DATE('2026-12-15', 'YYYY-MM-DD'), 1295150.00, 'ISSUED');

-- Data for PURCHASE_ORDER_LINE (9 rows)
INSERT INTO PURCHASE_ORDER_LINE (po_id, line_no, material_id, quantity_ordered, unit_purchase_cost, line_total) VALUES ('PO-2026-001', 1, 'MAT-CASE-001', 5000.00, 60.00, 300000.00);
INSERT INTO PURCHASE_ORDER_LINE (po_id, line_no, material_id, quantity_ordered, unit_purchase_cost, line_total) VALUES ('PO-2026-001', 2, 'MAT-CASE-002', 5000.00, 60.00, 300000.00);
INSERT INTO PURCHASE_ORDER_LINE (po_id, line_no, material_id, quantity_ordered, unit_purchase_cost, line_total) VALUES ('PO-2026-001', 3, 'MAT-CASE-003', 5000.00, 60.00, 300000.00);
INSERT INTO PURCHASE_ORDER_LINE (po_id, line_no, material_id, quantity_ordered, unit_purchase_cost, line_total) VALUES ('PO-2026-001', 4, 'MAT-CMOS-001', 2000.00, 50.00, 100000.00);
INSERT INTO PURCHASE_ORDER_LINE (po_id, line_no, material_id, quantity_ordered, unit_purchase_cost, line_total) VALUES ('PO-2026-001', 5, 'MAT-CMOS-002', 2000.00, 50.00, 100000.00);
INSERT INTO PURCHASE_ORDER_LINE (po_id, line_no, material_id, quantity_ordered, unit_purchase_cost, line_total) VALUES ('PO-2026-001', 6, 'MAT-CMOS-003', 2000.00, 50.00, 100000.00);
INSERT INTO PURCHASE_ORDER_LINE (po_id, line_no, material_id, quantity_ordered, unit_purchase_cost, line_total) VALUES ('PO-2026-001', 7, 'MAT-WIRE-001', 2000.00, 15.00, 30000.00);
INSERT INTO PURCHASE_ORDER_LINE (po_id, line_no, material_id, quantity_ordered, unit_purchase_cost, line_total) VALUES ('PO-2026-001', 8, 'MAT-WIRE-002', 1500.00, 12.50, 18750.00);
INSERT INTO PURCHASE_ORDER_LINE (po_id, line_no, material_id, quantity_ordered, unit_purchase_cost, line_total) VALUES ('PO-2026-001', 9, 'MAT-WIRE-003', 3200.00, 14.50, 46400.00);

-- =============================================================================
-- COMMIT TRANSACTION
-- =============================================================================
COMMIT;
