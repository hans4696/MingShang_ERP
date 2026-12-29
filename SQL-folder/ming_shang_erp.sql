-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 28, 2026 at 08:50 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ming_shang_erp`
--

-- --------------------------------------------------------

--
-- Table structure for table `ACCOUNTS_PAYABLE_VOUCHER`
--

CREATE TABLE `ACCOUNTS_PAYABLE_VOUCHER` (
  `ap_voucher_id` varchar(15) NOT NULL,
  `po_id` varchar(15) NOT NULL,
  `grn_id` varchar(15) NOT NULL,
  `approved_by` varchar(10) NOT NULL,
  `supplier_invoice_no` varchar(30) NOT NULL,
  `invoice_amount` decimal(12,2) NOT NULL,
  `payment_status` varchar(15) NOT NULL,
  `payment_due_date` date NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `ACCOUNTS_RECEIVABLE_INVOICE`
--

CREATE TABLE `ACCOUNTS_RECEIVABLE_INVOICE` (
  `ar_invoice_id` varchar(15) NOT NULL,
  `so_id` varchar(15) NOT NULL,
  `do_id` varchar(15) NOT NULL,
  `accountant_id` varchar(10) NOT NULL,
  `invoice_date` date NOT NULL,
  `total_billed` decimal(12,2) NOT NULL,
  `payment_status` varchar(15) NOT NULL,
  `due_date` date NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `ADDITIONAL_MATERIAL_REQUISITION`
--

CREATE TABLE `ADDITIONAL_MATERIAL_REQUISITION` (
  `amr_id` varchar(15) NOT NULL,
  `mo_id` varchar(15) NOT NULL,
  `material_id` varchar(15) NOT NULL,
  `requested_by` varchar(10) NOT NULL,
  `approved_by` varchar(10) DEFAULT NULL,
  `quantity_requested` decimal(10,2) NOT NULL,
  `scrap_reason` varchar(255) NOT NULL,
  `request_date` date NOT NULL,
  `amr_status` varchar(15) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `BOM_DETAIL`
--

CREATE TABLE `BOM_DETAIL` (
  `bom_id` varchar(15) NOT NULL,
  `material_id` varchar(15) NOT NULL,
  `quantity_required` decimal(10,3) NOT NULL,
  `scrap_allowance_pct` decimal(5,2) NOT NULL DEFAULT 0.00
) ;

--
-- Dumping data for table `BOM_DETAIL`
--

INSERT INTO `BOM_DETAIL` (`bom_id`, `material_id`, `quantity_required`, `scrap_allowance_pct`) VALUES
('BOM-360CAM-001', 'MAT-CASE-001', 1.000, 0.00),
('BOM-360CAM-001', 'MAT-CMOS-001', 1.000, 0.00),
('BOM-360CAM-001', 'MAT-WIRE-001', 1.000, 0.00),
('BOM-360CAM-002', 'MAT-CASE-002', 1.000, 0.00),
('BOM-360CAM-002', 'MAT-CMOS-002', 1.000, 0.00),
('BOM-360CAM-002', 'MAT-WIRE-002', 1.000, 0.00),
('BOM-360CAM-003', 'MAT-CASE-003', 1.000, 0.00),
('BOM-360CAM-003', 'MAT-CMOS-003', 1.000, 0.00),
('BOM-360CAM-003', 'MAT-WIRE-003', 1.000, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `BOM_HEADER`
--

CREATE TABLE `BOM_HEADER` (
  `bom_id` varchar(15) NOT NULL,
  `product_id` varchar(15) NOT NULL,
  `created_by` varchar(10) NOT NULL,
  `revision_no` varchar(10) NOT NULL,
  `effective_date` date NOT NULL,
  `is_active` char(1) NOT NULL
) ;

--
-- Dumping data for table `BOM_HEADER`
--

INSERT INTO `BOM_HEADER` (`bom_id`, `product_id`, `created_by`, `revision_no`, `effective_date`, `is_active`) VALUES
('BOM-360CAM-001', 'PRD-360CAM-001', 'EMP-003', 'V1.0', '2026-12-10', 'Y'),
('BOM-360CAM-002', 'PRD-360CAM-002', 'EMP-003', 'V1.0', '2026-12-10', 'Y'),
('BOM-360CAM-003', 'PRD-360CAM-003', 'EMP-003', 'V1.0', '2026-12-10', 'Y');

-- --------------------------------------------------------

--
-- Table structure for table `CUSTOMER`
--

CREATE TABLE `CUSTOMER` (
  `customer_id` varchar(12) NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `contact_person` varchar(60) NOT NULL,
  `contact_email` varchar(100) DEFAULT NULL,
  `phone_no` varchar(20) DEFAULT NULL,
  `billing_address` varchar(200) NOT NULL,
  `shipping_address` varchar(200) NOT NULL,
  `credit_terms` varchar(15) NOT NULL
) ;

--
-- Dumping data for table `CUSTOMER`
--

INSERT INTO `CUSTOMER` (`customer_id`, `company_name`, `contact_person`, `contact_email`, `phone_no`, `billing_address`, `shipping_address`, `credit_terms`) VALUES
('CUST-001', 'RapidKL Sdn Bhd', 'Ahmad', 'procurement@rapidkl.com', '+60-163242223', 'No1, Jalan 17', 'No1, Jalan 17', 'NET 30');

-- --------------------------------------------------------

--
-- Table structure for table `DELIVERY_ORDER`
--

CREATE TABLE `DELIVERY_ORDER` (
  `do_id` varchar(15) NOT NULL,
  `so_id` varchar(15) NOT NULL,
  `prepared_by` varchar(10) NOT NULL,
  `packing_list_no` varchar(25) NOT NULL,
  `dispatch_date` date NOT NULL,
  `customer_sign_off_status` varchar(15) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `DELIVERY_ORDER_LINE`
--

CREATE TABLE `DELIVERY_ORDER_LINE` (
  `do_id` varchar(15) NOT NULL,
  `line_no` int(11) NOT NULL,
  `inventory_id` varchar(15) NOT NULL,
  `quantity_shipped` int(11) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `DEPARTMENT`
--

CREATE TABLE `DEPARTMENT` (
  `dept_id` varchar(10) NOT NULL,
  `dept_name` varchar(60) NOT NULL,
  `location` varchar(80) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `DEPARTMENT`
--

INSERT INTO `DEPARTMENT` (`dept_id`, `dept_name`, `location`) VALUES
('DEPT-En', 'Engineering', 'Block Engineering'),
('DEPT-Fin', 'Finance', 'Office Finance'),
('DEPT-HR', 'HR', 'Office A'),
('DEPT-Logis', 'Logistics', 'Office Logistics'),
('DEPT-PMC', 'PMC-Production Material Planning', 'Factory A'),
('DEPT-PROD', 'Production', 'Factory A'),
('DEPT-Purc', 'Purchasing', 'Office C'),
('DEPT-QC', 'QA/QC', 'Block Quality'),
('DEPT-Sales', 'Sales', 'Office B'),
('DEPT-WH', 'Warehouse', 'Warehouse A');

-- --------------------------------------------------------

--
-- Table structure for table `EMPLOYEE`
--

CREATE TABLE `EMPLOYEE` (
  `emp_id` varchar(10) NOT NULL,
  `dept_id` varchar(10) NOT NULL,
  `first_name` varchar(40) NOT NULL,
  `last_name` varchar(40) NOT NULL,
  `job_title` varchar(60) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone_no` varchar(20) DEFAULT NULL,
  `hire_date` date NOT NULL,
  `employment_status` varchar(15) NOT NULL
) ;

--
-- Dumping data for table `EMPLOYEE`
--

INSERT INTO `EMPLOYEE` (`emp_id`, `dept_id`, `first_name`, `last_name`, `job_title`, `email`, `phone_no`, `hire_date`, `employment_status`) VALUES
('EMP-001', 'DEPT-HR', 'Wei Ming', 'Tan', 'HR Supervisor', 'weiming.tan@mingshang.com', '+60-123123123', '2026-12-12', 'ACTIVE'),
('EMP-002', 'DEPT-Sales', 'June', 'Yu', 'Sales Manager', 'june@mingshang.com', NULL, '2026-12-09', 'ACTIVE'),
('EMP-003', 'DEPT-En', 'Jonny', 'Lo', 'Senior Engineer', 'jonny@mingshang.com', NULL, '2026-12-03', 'ACTIVE'),
('EMP-004', 'DEPT-PMC', 'Lucious', 'U', 'PMC Manager', 'lucious.u@mingshang.com', NULL, '2026-12-03', 'ACTIVE'),
('EMP-005', 'DEPT-QC', 'Marattham', 'Ulanus', 'QC Manager', 'marattham.u@mingshang.com', NULL, '2026-12-03', 'ACTIVE'),
('EMP-006', 'DEPT-WH', 'Lisa', 'Su', 'Warehouse Manager', 'lisaS@mingshang.com', NULL, '2026-12-02', 'ACTIVE'),
('EMP-007', 'DEPT-PROD', 'Chee Wee', 'Lim', 'Production Manager', 'cheewee@mingshang.com', NULL, '2026-12-02', 'ACTIVE'),
('EMP-008', 'DEPT-Logis', 'Joseph', 'Ling', 'Logistics Manager', 'joseph@mingshang.com', NULL, '2026-12-02', 'ACTIVE'),
('EMP-009', 'DEPT-Fin', 'Hui Xin', 'Wang', 'Finance Manager', 'huixin@mingshang.com', NULL, '2026-12-01', 'ACTIVE'),
('EMP-010', 'DEPT-Purc', 'Ting Ting', 'Lee', 'Purchasing Manager', 'tt.lee@mingshang.com', NULL, '2026-12-01', 'ACTIVE');

-- --------------------------------------------------------

--
-- Table structure for table `ENGINEERING_MATERIAL_REQUEST`
--

CREATE TABLE `ENGINEERING_MATERIAL_REQUEST` (
  `emr_id` varchar(15) NOT NULL,
  `material_id` varchar(15) NOT NULL,
  `engineer_id` varchar(10) NOT NULL,
  `quantity_used` decimal(10,2) NOT NULL,
  `purpose_description` varchar(255) NOT NULL,
  `request_date` date NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `FINISHED_GOODS_INBOUND`
--

CREATE TABLE `FINISHED_GOODS_INBOUND` (
  `fg_in_id` varchar(15) NOT NULL,
  `mo_id` varchar(15) NOT NULL,
  `fqc_id` varchar(15) NOT NULL,
  `warehouse_pic_id` varchar(10) NOT NULL,
  `delivered_by_id` varchar(10) NOT NULL,
  `inbound_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `FINISHED_GOODS_OUTBOUND`
--

CREATE TABLE `FINISHED_GOODS_OUTBOUND` (
  `fg_out_id` varchar(15) NOT NULL,
  `do_id` varchar(15) NOT NULL,
  `warehouse_pic_id` varchar(10) NOT NULL,
  `outbound_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `FINISHED_GOODS_OUTBOUND_DETAIL`
--

CREATE TABLE `FINISHED_GOODS_OUTBOUND_DETAIL` (
  `fg_out_id` varchar(15) NOT NULL,
  `inventory_id` varchar(15) NOT NULL,
  `quantity_issued` int(11) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `FQC_INSPECTION`
--

CREATE TABLE `FQC_INSPECTION` (
  `fqc_id` varchar(15) NOT NULL,
  `mo_id` varchar(15) NOT NULL,
  `inspector_id` varchar(10) NOT NULL,
  `inspection_date` date NOT NULL,
  `batch_lot_number` varchar(30) NOT NULL,
  `units_passed` int(11) NOT NULL,
  `units_failed` int(11) NOT NULL,
  `result_status` varchar(20) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `GOODS_RECEIPT_NOTE`
--

CREATE TABLE `GOODS_RECEIPT_NOTE` (
  `grn_id` varchar(15) NOT NULL,
  `po_id` varchar(15) NOT NULL,
  `received_by` varchar(10) NOT NULL,
  `receipt_date` date NOT NULL,
  `supplier_do_no` varchar(30) NOT NULL,
  `storage_zone` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `GOODS_RECEIPT_NOTE_LINE`
--

CREATE TABLE `GOODS_RECEIPT_NOTE_LINE` (
  `grn_id` varchar(15) NOT NULL,
  `line_no` int(11) NOT NULL,
  `material_id` varchar(15) NOT NULL,
  `iqc_id` varchar(15) NOT NULL,
  `quantity_received` decimal(10,2) NOT NULL,
  `quantity_rejected` decimal(10,2) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `INVENTORY`
--

CREATE TABLE `INVENTORY` (
  `inventory_id` varchar(15) NOT NULL,
  `lot_number` varchar(30) NOT NULL,
  `item_type` varchar(20) NOT NULL,
  `material_id` varchar(15) DEFAULT NULL,
  `product_id` varchar(15) DEFAULT NULL,
  `rm_in_id` varchar(15) DEFAULT NULL,
  `fg_in_id` varchar(15) DEFAULT NULL,
  `storage_location` varchar(40) NOT NULL,
  `bin_location` varchar(20) NOT NULL,
  `initial_quantity` decimal(10,2) NOT NULL,
  `remaining_quantity` decimal(10,2) NOT NULL,
  `inbound_date` date NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `IQC_INSPECTION`
--

CREATE TABLE `IQC_INSPECTION` (
  `iqc_id` varchar(15) NOT NULL,
  `po_id` varchar(15) NOT NULL,
  `po_line_no` int(11) NOT NULL,
  `inspector_id` varchar(10) NOT NULL,
  `inspection_date` date NOT NULL,
  `sample_size_inspected` int(11) NOT NULL,
  `defects_found` int(11) NOT NULL,
  `overall_result` varchar(20) NOT NULL,
  `remarks` varchar(255) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `LOGISTICS_WAYBILL`
--

CREATE TABLE `LOGISTICS_WAYBILL` (
  `waybill_id` varchar(15) NOT NULL,
  `do_id` varchar(15) NOT NULL,
  `carrier_name` varchar(60) NOT NULL,
  `vehicle_plate_no` varchar(20) NOT NULL,
  `driver_name` varchar(60) NOT NULL,
  `shipment_status` varchar(15) NOT NULL,
  `delivery_timestamp` datetime DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `MANUFACTURING_ORDER`
--

CREATE TABLE `MANUFACTURING_ORDER` (
  `mo_id` varchar(15) NOT NULL,
  `so_id` varchar(15) DEFAULT NULL,
  `product_id` varchar(15) NOT NULL,
  `bom_id` varchar(15) NOT NULL,
  `planner_id` varchar(10) NOT NULL,
  `planned_quantity` int(11) NOT NULL,
  `completed_quantity` int(11) NOT NULL DEFAULT 0,
  `scheduled_start_date` date NOT NULL,
  `scheduled_end_date` date NOT NULL,
  `mo_status` varchar(15) NOT NULL
) ;

--
-- Dumping data for table `MANUFACTURING_ORDER`
--

INSERT INTO `MANUFACTURING_ORDER` (`mo_id`, `so_id`, `product_id`, `bom_id`, `planner_id`, `planned_quantity`, `completed_quantity`, `scheduled_start_date`, `scheduled_end_date`, `mo_status`) VALUES
('MO-2026-1212', 'SO-2026-1212', 'PRD-360CAM-001', 'BOM-360CAM-001', 'EMP-004', 1000, 0, '2026-12-14', '2026-12-27', 'RELEASED');

-- --------------------------------------------------------

--
-- Table structure for table `MATERIAL_OUTBOUND_DETAIL`
--

CREATE TABLE `MATERIAL_OUTBOUND_DETAIL` (
  `rm_out_id` varchar(15) NOT NULL,
  `inventory_id` varchar(15) NOT NULL,
  `quantity_issued` decimal(10,2) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `MATERIAL_REQUISITION`
--

CREATE TABLE `MATERIAL_REQUISITION` (
  `mrf_id` varchar(15) NOT NULL,
  `mo_id` varchar(15) NOT NULL,
  `issued_by` varchar(10) NOT NULL,
  `received_by` varchar(10) NOT NULL,
  `issue_date` date NOT NULL,
  `mrf_status` varchar(15) NOT NULL
) ;

--
-- Dumping data for table `MATERIAL_REQUISITION`
--

INSERT INTO `MATERIAL_REQUISITION` (`mrf_id`, `mo_id`, `issued_by`, `received_by`, `issue_date`, `mrf_status`) VALUES
('MRF-2026-1212', 'MO-2026-1212', 'EMP-004', 'EMP-007', '2026-12-14', 'REQUESTED');

-- --------------------------------------------------------

--
-- Table structure for table `MATERIAL_REQUISITION_LINE`
--

CREATE TABLE `MATERIAL_REQUISITION_LINE` (
  `mrf_id` varchar(15) NOT NULL,
  `line_no` int(11) NOT NULL,
  `material_id` varchar(15) NOT NULL,
  `quantity_requested` decimal(10,2) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `PRODUCT`
--

CREATE TABLE `PRODUCT` (
  `product_id` varchar(15) NOT NULL,
  `product_name` varchar(100) NOT NULL,
  `category` varchar(40) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `product_status` varchar(15) NOT NULL
) ;

--
-- Dumping data for table `PRODUCT`
--

INSERT INTO `PRODUCT` (`product_id`, `product_name`, `category`, `description`, `unit_price`, `product_status`) VALUES
('PRD-360CAM-001', '360 Surround Camera', '360 Camera', 'Camera', 1000.00, 'ACTIVE'),
('PRD-360CAM-002', '360 Surround Camera type-2', '360 Camera', 'Camera', 1500.00, 'ACTIVE'),
('PRD-360CAM-003', '360 Surround Camera type-3', '360 Camera', 'Camera', 2000.00, 'ACTIVE');

-- --------------------------------------------------------

--
-- Table structure for table `PURCHASE_ORDER`
--

CREATE TABLE `PURCHASE_ORDER` (
  `po_id` varchar(15) NOT NULL,
  `pr_id` varchar(15) NOT NULL,
  `supplier_id` varchar(12) NOT NULL,
  `buyer_id` varchar(10) NOT NULL,
  `po_date` date NOT NULL,
  `expected_delivery_date` date NOT NULL,
  `total_cost` decimal(12,2) NOT NULL,
  `po_status` varchar(20) NOT NULL
) ;

--
-- Dumping data for table `PURCHASE_ORDER`
--

INSERT INTO `PURCHASE_ORDER` (`po_id`, `pr_id`, `supplier_id`, `buyer_id`, `po_date`, `expected_delivery_date`, `total_cost`, `po_status`) VALUES
('PO-2026-001', 'PR-2026-001', 'SUP-WIRE-001', 'EMP-010', '2026-12-12', '2026-12-15', 1295150.00, 'ISSUED');

-- --------------------------------------------------------

--
-- Table structure for table `PURCHASE_ORDER_LINE`
--

CREATE TABLE `PURCHASE_ORDER_LINE` (
  `po_id` varchar(15) NOT NULL,
  `line_no` int(11) NOT NULL,
  `material_id` varchar(15) NOT NULL,
  `quantity_ordered` decimal(10,2) NOT NULL,
  `unit_purchase_cost` decimal(10,2) NOT NULL,
  `line_total` decimal(12,2) NOT NULL
) ;

--
-- Dumping data for table `PURCHASE_ORDER_LINE`
--

INSERT INTO `PURCHASE_ORDER_LINE` (`po_id`, `line_no`, `material_id`, `quantity_ordered`, `unit_purchase_cost`, `line_total`) VALUES
('PO-2026-001', 1, 'MAT-CASE-001', 5000.00, 60.00, 300000.00),
('PO-2026-001', 2, 'MAT-CASE-002', 5000.00, 60.00, 300000.00),
('PO-2026-001', 3, 'MAT-CASE-003', 5000.00, 60.00, 300000.00),
('PO-2026-001', 4, 'MAT-CMOS-001', 2000.00, 50.00, 100000.00),
('PO-2026-001', 5, 'MAT-CMOS-002', 2000.00, 50.00, 100000.00),
('PO-2026-001', 6, 'MAT-CMOS-003', 2000.00, 50.00, 100000.00),
('PO-2026-001', 7, 'MAT-WIRE-001', 2000.00, 15.00, 30000.00),
('PO-2026-001', 8, 'MAT-WIRE-002', 1500.00, 12.50, 18750.00),
('PO-2026-001', 9, 'MAT-WIRE-003', 3200.00, 14.50, 46400.00);

-- --------------------------------------------------------

--
-- Table structure for table `PURCHASE_REQUISITION`
--

CREATE TABLE `PURCHASE_REQUISITION` (
  `pr_id` varchar(15) NOT NULL,
  `so_id` varchar(15) DEFAULT NULL,
  `requested_by` varchar(10) NOT NULL,
  `approved_by` varchar(10) DEFAULT NULL,
  `request_date` date NOT NULL,
  `required_by_date` date NOT NULL,
  `pr_status` varchar(15) NOT NULL
) ;

--
-- Dumping data for table `PURCHASE_REQUISITION`
--

INSERT INTO `PURCHASE_REQUISITION` (`pr_id`, `so_id`, `requested_by`, `approved_by`, `request_date`, `required_by_date`, `pr_status`) VALUES
('PR-2026-001', 'SO-2026-1212', 'EMP-004', 'EMP-004', '2026-12-12', '2026-12-22', 'APPROVED');

-- --------------------------------------------------------

--
-- Table structure for table `PURCHASE_REQUISITION_LINE`
--

CREATE TABLE `PURCHASE_REQUISITION_LINE` (
  `pr_id` varchar(15) NOT NULL,
  `line_no` int(11) NOT NULL,
  `material_id` varchar(15) NOT NULL,
  `quantity_requested` decimal(10,2) NOT NULL
) ;

--
-- Dumping data for table `PURCHASE_REQUISITION_LINE`
--

INSERT INTO `PURCHASE_REQUISITION_LINE` (`pr_id`, `line_no`, `material_id`, `quantity_requested`) VALUES
('PR-2026-001', 1, 'MAT-CASE-001', 5000.00),
('PR-2026-001', 2, 'MAT-CASE-002', 5000.00),
('PR-2026-001', 3, 'MAT-CASE-003', 5000.00),
('PR-2026-001', 4, 'MAT-CMOS-001', 2000.00),
('PR-2026-001', 5, 'MAT-CMOS-002', 2000.00),
('PR-2026-001', 6, 'MAT-CMOS-003', 2000.00),
('PR-2026-001', 7, 'MAT-WIRE-001', 2000.00),
('PR-2026-001', 8, 'MAT-WIRE-002', 1500.00),
('PR-2026-001', 9, 'MAT-WIRE-003', 3200.00);

-- --------------------------------------------------------

--
-- Table structure for table `RAW_MATERIAL`
--

CREATE TABLE `RAW_MATERIAL` (
  `material_id` varchar(15) NOT NULL,
  `material_name` varchar(100) NOT NULL,
  `material_type` varchar(40) NOT NULL,
  `unit_of_measure` varchar(15) NOT NULL,
  `unit_cost` decimal(10,2) NOT NULL,
  `reorder_level` decimal(10,2) NOT NULL
) ;

--
-- Dumping data for table `RAW_MATERIAL`
--

INSERT INTO `RAW_MATERIAL` (`material_id`, `material_name`, `material_type`, `unit_of_measure`, `unit_cost`, `reorder_level`) VALUES
('MAT-CASE-001', 'Case Type-1', 'Casing', 'PCS', 60.00, 200.00),
('MAT-CASE-002', 'Case Type-2', 'Casing', 'PCS', 60.00, 200.00),
('MAT-CASE-003', 'Case Type-3', 'Casing', 'PCS', 60.00, 200.00),
('MAT-CMOS-001', 'SONY IMX327', 'Camera Sensor', 'PCS', 50.00, 500.00),
('MAT-CMOS-002', 'SONY IMX390', 'Camera Sensor', 'PCS', 50.00, 500.00),
('MAT-CMOS-003', 'SONY IMX450', 'Camera Sensor', 'PCS', 50.00, 500.00),
('MAT-WIRE-001', 'Copper Wire', 'WIRE', 'meter', 15.00, 1000.00),
('MAT-WIRE-002', 'Copper Wire 2ohm', 'WIRE', 'meter', 12.50, 1000.00),
('MAT-WIRE-003', 'Copper Wire 10ohm', 'WIRE', 'meter', 14.50, 1000.00);

-- --------------------------------------------------------

--
-- Table structure for table `RAW_MATERIAL_INBOUND`
--

CREATE TABLE `RAW_MATERIAL_INBOUND` (
  `rm_in_id` varchar(15) NOT NULL,
  `grn_id` varchar(15) NOT NULL,
  `warehouse_pic_id` varchar(10) NOT NULL,
  `inbound_date` date NOT NULL,
  `remarks` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `RAW_MATERIAL_OUTBOUND`
--

CREATE TABLE `RAW_MATERIAL_OUTBOUND` (
  `rm_out_id` varchar(15) NOT NULL,
  `source_type` varchar(10) NOT NULL,
  `mrf_id` varchar(15) DEFAULT NULL,
  `amr_id` varchar(15) DEFAULT NULL,
  `emr_id` varchar(15) DEFAULT NULL,
  `warehouse_pic_id` varchar(10) NOT NULL,
  `received_by_id` varchar(10) NOT NULL,
  `outbound_date` date NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `SALES_ORDER`
--

CREATE TABLE `SALES_ORDER` (
  `so_id` varchar(15) NOT NULL,
  `customer_id` varchar(12) NOT NULL,
  `sales_rep_id` varchar(10) NOT NULL,
  `order_date` date NOT NULL,
  `promised_delivery_date` date NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `order_status` varchar(15) NOT NULL
) ;

--
-- Dumping data for table `SALES_ORDER`
--

INSERT INTO `SALES_ORDER` (`so_id`, `customer_id`, `sales_rep_id`, `order_date`, `promised_delivery_date`, `total_amount`, `order_status`) VALUES
('SO-2026-1212', 'CUST-001', 'EMP-002', '2026-12-01', '2026-12-31', 167000.00, 'CONFIRMED'),
('SO-2026-1212-1', 'CUST-001', 'EMP-002', '2026-12-03', '2026-12-31', 50000.00, 'CONFIRMED');

-- --------------------------------------------------------

--
-- Table structure for table `SALES_ORDER_LINE`
--

CREATE TABLE `SALES_ORDER_LINE` (
  `so_id` varchar(15) NOT NULL,
  `line_no` int(11) NOT NULL,
  `product_id` varchar(15) NOT NULL,
  `quantity_ordered` int(11) NOT NULL,
  `unit_selling_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ;

--
-- Dumping data for table `SALES_ORDER_LINE`
--

INSERT INTO `SALES_ORDER_LINE` (`so_id`, `line_no`, `product_id`, `quantity_ordered`, `unit_selling_price`, `subtotal`) VALUES
('SO-2026-1212', 1, 'PRD-360CAM-001', 50, 2000.00, 100000.00),
('SO-2026-1212', 2, 'PRD-360CAM-002', 20, 1750.00, 35000.00),
('SO-2026-1212', 3, 'PRD-360CAM-003', 10, 3200.00, 32000.00),
('SO-2026-1212-1', 1, 'PRD-360CAM-001', 20, 2000.00, 20000.00);

-- --------------------------------------------------------

--
-- Table structure for table `SUPPLIER`
--

CREATE TABLE `SUPPLIER` (
  `supplier_id` varchar(12) NOT NULL,
  `supplier_name` varchar(100) NOT NULL,
  `contact_person` varchar(60) NOT NULL,
  `contact_email` varchar(100) DEFAULT NULL,
  `phone_no` varchar(20) DEFAULT NULL,
  `office_address` varchar(200) NOT NULL,
  `payment_terms` varchar(15) NOT NULL,
  `lead_time` int(11) NOT NULL
) ;

--
-- Dumping data for table `SUPPLIER`
--

INSERT INTO `SUPPLIER` (`supplier_id`, `supplier_name`, `contact_person`, `contact_email`, `phone_no`, `office_address`, `payment_terms`, `lead_time`) VALUES
('SUP-WIRE-001', 'Finecables', 'Kenji', 'fc@finecable.com', '+601781312313', 'Malaysia', 'NET 30', 15);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ACCOUNTS_PAYABLE_VOUCHER`
--
ALTER TABLE `ACCOUNTS_PAYABLE_VOUCHER`
  ADD PRIMARY KEY (`ap_voucher_id`),
  ADD UNIQUE KEY `uk_ap_grn` (`grn_id`),
  ADD KEY `fk_ap_po` (`po_id`),
  ADD KEY `fk_ap_approver` (`approved_by`);

--
-- Indexes for table `ACCOUNTS_RECEIVABLE_INVOICE`
--
ALTER TABLE `ACCOUNTS_RECEIVABLE_INVOICE`
  ADD PRIMARY KEY (`ar_invoice_id`),
  ADD UNIQUE KEY `uk_ar_do` (`do_id`),
  ADD KEY `fk_ar_so` (`so_id`),
  ADD KEY `fk_ar_accountant` (`accountant_id`);

--
-- Indexes for table `ADDITIONAL_MATERIAL_REQUISITION`
--
ALTER TABLE `ADDITIONAL_MATERIAL_REQUISITION`
  ADD PRIMARY KEY (`amr_id`),
  ADD KEY `fk_amr_mo` (`mo_id`),
  ADD KEY `fk_amr_material` (`material_id`),
  ADD KEY `fk_amr_requested_by` (`requested_by`),
  ADD KEY `fk_amr_approved_by` (`approved_by`);

--
-- Indexes for table `BOM_DETAIL`
--
ALTER TABLE `BOM_DETAIL`
  ADD PRIMARY KEY (`bom_id`,`material_id`),
  ADD KEY `fk_bomdet_material` (`material_id`);

--
-- Indexes for table `BOM_HEADER`
--
ALTER TABLE `BOM_HEADER`
  ADD PRIMARY KEY (`bom_id`),
  ADD UNIQUE KEY `uk_bom_prod_rev` (`product_id`,`revision_no`),
  ADD KEY `fk_bom_creator` (`created_by`);

--
-- Indexes for table `CUSTOMER`
--
ALTER TABLE `CUSTOMER`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `uk_customer_company` (`company_name`);

--
-- Indexes for table `DELIVERY_ORDER`
--
ALTER TABLE `DELIVERY_ORDER`
  ADD PRIMARY KEY (`do_id`),
  ADD UNIQUE KEY `uk_do_packing_list` (`packing_list_no`),
  ADD KEY `fk_do_so` (`so_id`),
  ADD KEY `fk_do_prepared_by` (`prepared_by`);

--
-- Indexes for table `DELIVERY_ORDER_LINE`
--
ALTER TABLE `DELIVERY_ORDER_LINE`
  ADD PRIMARY KEY (`do_id`,`line_no`),
  ADD KEY `fk_dol_inv` (`inventory_id`);

--
-- Indexes for table `DEPARTMENT`
--
ALTER TABLE `DEPARTMENT`
  ADD PRIMARY KEY (`dept_id`),
  ADD UNIQUE KEY `uk_department_name` (`dept_name`);

--
-- Indexes for table `EMPLOYEE`
--
ALTER TABLE `EMPLOYEE`
  ADD PRIMARY KEY (`emp_id`),
  ADD UNIQUE KEY `uk_employee_email` (`email`),
  ADD KEY `fk_employee_dept` (`dept_id`);

--
-- Indexes for table `ENGINEERING_MATERIAL_REQUEST`
--
ALTER TABLE `ENGINEERING_MATERIAL_REQUEST`
  ADD PRIMARY KEY (`emr_id`),
  ADD KEY `fk_emr_material` (`material_id`),
  ADD KEY `fk_emr_engineer` (`engineer_id`);

--
-- Indexes for table `FINISHED_GOODS_INBOUND`
--
ALTER TABLE `FINISHED_GOODS_INBOUND`
  ADD PRIMARY KEY (`fg_in_id`),
  ADD UNIQUE KEY `uk_fgin_fqc` (`fqc_id`),
  ADD KEY `fk_fgin_mo` (`mo_id`),
  ADD KEY `fk_fgin_pic` (`warehouse_pic_id`),
  ADD KEY `fk_fgin_delivered_by` (`delivered_by_id`);

--
-- Indexes for table `FINISHED_GOODS_OUTBOUND`
--
ALTER TABLE `FINISHED_GOODS_OUTBOUND`
  ADD PRIMARY KEY (`fg_out_id`),
  ADD UNIQUE KEY `uk_fgout_do` (`do_id`),
  ADD KEY `fk_fgout_pic` (`warehouse_pic_id`);

--
-- Indexes for table `FINISHED_GOODS_OUTBOUND_DETAIL`
--
ALTER TABLE `FINISHED_GOODS_OUTBOUND_DETAIL`
  ADD PRIMARY KEY (`fg_out_id`,`inventory_id`),
  ADD KEY `fk_fgod_inv` (`inventory_id`);

--
-- Indexes for table `FQC_INSPECTION`
--
ALTER TABLE `FQC_INSPECTION`
  ADD PRIMARY KEY (`fqc_id`),
  ADD KEY `fk_fqc_mo` (`mo_id`),
  ADD KEY `fk_fqc_inspector` (`inspector_id`);

--
-- Indexes for table `GOODS_RECEIPT_NOTE`
--
ALTER TABLE `GOODS_RECEIPT_NOTE`
  ADD PRIMARY KEY (`grn_id`),
  ADD KEY `fk_grn_po` (`po_id`),
  ADD KEY `fk_grn_received_by` (`received_by`);

--
-- Indexes for table `GOODS_RECEIPT_NOTE_LINE`
--
ALTER TABLE `GOODS_RECEIPT_NOTE_LINE`
  ADD PRIMARY KEY (`grn_id`,`line_no`),
  ADD UNIQUE KEY `uk_grnl_iqc` (`iqc_id`),
  ADD KEY `fk_grnl_material` (`material_id`);

--
-- Indexes for table `INVENTORY`
--
ALTER TABLE `INVENTORY`
  ADD PRIMARY KEY (`inventory_id`),
  ADD UNIQUE KEY `uk_inv_lot` (`lot_number`),
  ADD KEY `fk_inv_material` (`material_id`),
  ADD KEY `fk_inv_product` (`product_id`),
  ADD KEY `fk_inv_rmin` (`rm_in_id`),
  ADD KEY `fk_inv_fgin` (`fg_in_id`);

--
-- Indexes for table `IQC_INSPECTION`
--
ALTER TABLE `IQC_INSPECTION`
  ADD PRIMARY KEY (`iqc_id`),
  ADD UNIQUE KEY `uk_iqc_po_line` (`po_id`,`po_line_no`),
  ADD KEY `fk_iqc_inspector` (`inspector_id`);

--
-- Indexes for table `LOGISTICS_WAYBILL`
--
ALTER TABLE `LOGISTICS_WAYBILL`
  ADD PRIMARY KEY (`waybill_id`),
  ADD UNIQUE KEY `uk_waybill_do` (`do_id`);

--
-- Indexes for table `MANUFACTURING_ORDER`
--
ALTER TABLE `MANUFACTURING_ORDER`
  ADD PRIMARY KEY (`mo_id`),
  ADD KEY `fk_mo_so` (`so_id`),
  ADD KEY `fk_mo_product` (`product_id`),
  ADD KEY `fk_mo_bom` (`bom_id`),
  ADD KEY `fk_mo_planner` (`planner_id`);

--
-- Indexes for table `MATERIAL_OUTBOUND_DETAIL`
--
ALTER TABLE `MATERIAL_OUTBOUND_DETAIL`
  ADD PRIMARY KEY (`rm_out_id`,`inventory_id`),
  ADD KEY `fk_mod_inv` (`inventory_id`);

--
-- Indexes for table `MATERIAL_REQUISITION`
--
ALTER TABLE `MATERIAL_REQUISITION`
  ADD PRIMARY KEY (`mrf_id`),
  ADD UNIQUE KEY `uk_mrf_mo` (`mo_id`),
  ADD KEY `fk_mrf_issued_by` (`issued_by`),
  ADD KEY `fk_mrf_received_by` (`received_by`);

--
-- Indexes for table `MATERIAL_REQUISITION_LINE`
--
ALTER TABLE `MATERIAL_REQUISITION_LINE`
  ADD PRIMARY KEY (`mrf_id`,`line_no`),
  ADD KEY `fk_mrfl_material` (`material_id`);

--
-- Indexes for table `PRODUCT`
--
ALTER TABLE `PRODUCT`
  ADD PRIMARY KEY (`product_id`);

--
-- Indexes for table `PURCHASE_ORDER`
--
ALTER TABLE `PURCHASE_ORDER`
  ADD PRIMARY KEY (`po_id`),
  ADD KEY `fk_po_pr` (`pr_id`),
  ADD KEY `fk_po_supplier` (`supplier_id`),
  ADD KEY `fk_po_buyer` (`buyer_id`);

--
-- Indexes for table `PURCHASE_ORDER_LINE`
--
ALTER TABLE `PURCHASE_ORDER_LINE`
  ADD PRIMARY KEY (`po_id`,`line_no`),
  ADD KEY `fk_pol_material` (`material_id`);

--
-- Indexes for table `PURCHASE_REQUISITION`
--
ALTER TABLE `PURCHASE_REQUISITION`
  ADD PRIMARY KEY (`pr_id`),
  ADD KEY `fk_pr_so` (`so_id`),
  ADD KEY `fk_pr_requested_by` (`requested_by`),
  ADD KEY `fk_pr_approved_by` (`approved_by`);

--
-- Indexes for table `PURCHASE_REQUISITION_LINE`
--
ALTER TABLE `PURCHASE_REQUISITION_LINE`
  ADD PRIMARY KEY (`pr_id`,`line_no`),
  ADD KEY `fk_prl_material` (`material_id`);

--
-- Indexes for table `RAW_MATERIAL`
--
ALTER TABLE `RAW_MATERIAL`
  ADD PRIMARY KEY (`material_id`);

--
-- Indexes for table `RAW_MATERIAL_INBOUND`
--
ALTER TABLE `RAW_MATERIAL_INBOUND`
  ADD PRIMARY KEY (`rm_in_id`),
  ADD KEY `fk_rmin_grn` (`grn_id`),
  ADD KEY `fk_rmin_pic` (`warehouse_pic_id`);

--
-- Indexes for table `RAW_MATERIAL_OUTBOUND`
--
ALTER TABLE `RAW_MATERIAL_OUTBOUND`
  ADD PRIMARY KEY (`rm_out_id`),
  ADD UNIQUE KEY `uk_rmout_mrf` (`mrf_id`),
  ADD UNIQUE KEY `uk_rmout_amr` (`amr_id`),
  ADD UNIQUE KEY `uk_rmout_emr` (`emr_id`),
  ADD KEY `fk_rmout_pic` (`warehouse_pic_id`),
  ADD KEY `fk_rmout_received_by` (`received_by_id`);

--
-- Indexes for table `SALES_ORDER`
--
ALTER TABLE `SALES_ORDER`
  ADD PRIMARY KEY (`so_id`),
  ADD KEY `fk_so_customer` (`customer_id`),
  ADD KEY `fk_so_sales_rep` (`sales_rep_id`);

--
-- Indexes for table `SALES_ORDER_LINE`
--
ALTER TABLE `SALES_ORDER_LINE`
  ADD PRIMARY KEY (`so_id`,`line_no`),
  ADD KEY `fk_sol_product` (`product_id`);

--
-- Indexes for table `SUPPLIER`
--
ALTER TABLE `SUPPLIER`
  ADD PRIMARY KEY (`supplier_id`),
  ADD UNIQUE KEY `uk_supplier_name` (`supplier_name`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ACCOUNTS_PAYABLE_VOUCHER`
--
ALTER TABLE `ACCOUNTS_PAYABLE_VOUCHER`
  ADD CONSTRAINT `fk_ap_approver` FOREIGN KEY (`approved_by`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_ap_grn` FOREIGN KEY (`grn_id`) REFERENCES `GOODS_RECEIPT_NOTE` (`grn_id`),
  ADD CONSTRAINT `fk_ap_po` FOREIGN KEY (`po_id`) REFERENCES `PURCHASE_ORDER` (`po_id`);

--
-- Constraints for table `ACCOUNTS_RECEIVABLE_INVOICE`
--
ALTER TABLE `ACCOUNTS_RECEIVABLE_INVOICE`
  ADD CONSTRAINT `fk_ar_accountant` FOREIGN KEY (`accountant_id`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_ar_do` FOREIGN KEY (`do_id`) REFERENCES `DELIVERY_ORDER` (`do_id`),
  ADD CONSTRAINT `fk_ar_so` FOREIGN KEY (`so_id`) REFERENCES `SALES_ORDER` (`so_id`);

--
-- Constraints for table `ADDITIONAL_MATERIAL_REQUISITION`
--
ALTER TABLE `ADDITIONAL_MATERIAL_REQUISITION`
  ADD CONSTRAINT `fk_amr_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_amr_material` FOREIGN KEY (`material_id`) REFERENCES `RAW_MATERIAL` (`material_id`),
  ADD CONSTRAINT `fk_amr_mo` FOREIGN KEY (`mo_id`) REFERENCES `MANUFACTURING_ORDER` (`mo_id`),
  ADD CONSTRAINT `fk_amr_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `EMPLOYEE` (`emp_id`);

--
-- Constraints for table `BOM_DETAIL`
--
ALTER TABLE `BOM_DETAIL`
  ADD CONSTRAINT `fk_bomdet_header` FOREIGN KEY (`bom_id`) REFERENCES `BOM_HEADER` (`bom_id`),
  ADD CONSTRAINT `fk_bomdet_material` FOREIGN KEY (`material_id`) REFERENCES `RAW_MATERIAL` (`material_id`);

--
-- Constraints for table `BOM_HEADER`
--
ALTER TABLE `BOM_HEADER`
  ADD CONSTRAINT `fk_bom_creator` FOREIGN KEY (`created_by`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_bom_product` FOREIGN KEY (`product_id`) REFERENCES `PRODUCT` (`product_id`);

--
-- Constraints for table `DELIVERY_ORDER`
--
ALTER TABLE `DELIVERY_ORDER`
  ADD CONSTRAINT `fk_do_prepared_by` FOREIGN KEY (`prepared_by`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_do_so` FOREIGN KEY (`so_id`) REFERENCES `SALES_ORDER` (`so_id`);

--
-- Constraints for table `DELIVERY_ORDER_LINE`
--
ALTER TABLE `DELIVERY_ORDER_LINE`
  ADD CONSTRAINT `fk_dol_do` FOREIGN KEY (`do_id`) REFERENCES `DELIVERY_ORDER` (`do_id`),
  ADD CONSTRAINT `fk_dol_inv` FOREIGN KEY (`inventory_id`) REFERENCES `INVENTORY` (`inventory_id`);

--
-- Constraints for table `EMPLOYEE`
--
ALTER TABLE `EMPLOYEE`
  ADD CONSTRAINT `fk_employee_dept` FOREIGN KEY (`dept_id`) REFERENCES `DEPARTMENT` (`dept_id`);

--
-- Constraints for table `ENGINEERING_MATERIAL_REQUEST`
--
ALTER TABLE `ENGINEERING_MATERIAL_REQUEST`
  ADD CONSTRAINT `fk_emr_engineer` FOREIGN KEY (`engineer_id`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_emr_material` FOREIGN KEY (`material_id`) REFERENCES `RAW_MATERIAL` (`material_id`);

--
-- Constraints for table `FINISHED_GOODS_INBOUND`
--
ALTER TABLE `FINISHED_GOODS_INBOUND`
  ADD CONSTRAINT `fk_fgin_delivered_by` FOREIGN KEY (`delivered_by_id`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_fgin_fqc` FOREIGN KEY (`fqc_id`) REFERENCES `FQC_INSPECTION` (`fqc_id`),
  ADD CONSTRAINT `fk_fgin_mo` FOREIGN KEY (`mo_id`) REFERENCES `MANUFACTURING_ORDER` (`mo_id`),
  ADD CONSTRAINT `fk_fgin_pic` FOREIGN KEY (`warehouse_pic_id`) REFERENCES `EMPLOYEE` (`emp_id`);

--
-- Constraints for table `FINISHED_GOODS_OUTBOUND`
--
ALTER TABLE `FINISHED_GOODS_OUTBOUND`
  ADD CONSTRAINT `fk_fgout_do` FOREIGN KEY (`do_id`) REFERENCES `DELIVERY_ORDER` (`do_id`),
  ADD CONSTRAINT `fk_fgout_pic` FOREIGN KEY (`warehouse_pic_id`) REFERENCES `EMPLOYEE` (`emp_id`);

--
-- Constraints for table `FINISHED_GOODS_OUTBOUND_DETAIL`
--
ALTER TABLE `FINISHED_GOODS_OUTBOUND_DETAIL`
  ADD CONSTRAINT `fk_fgod_fgout` FOREIGN KEY (`fg_out_id`) REFERENCES `FINISHED_GOODS_OUTBOUND` (`fg_out_id`),
  ADD CONSTRAINT `fk_fgod_inv` FOREIGN KEY (`inventory_id`) REFERENCES `INVENTORY` (`inventory_id`);

--
-- Constraints for table `FQC_INSPECTION`
--
ALTER TABLE `FQC_INSPECTION`
  ADD CONSTRAINT `fk_fqc_inspector` FOREIGN KEY (`inspector_id`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_fqc_mo` FOREIGN KEY (`mo_id`) REFERENCES `MANUFACTURING_ORDER` (`mo_id`);

--
-- Constraints for table `GOODS_RECEIPT_NOTE`
--
ALTER TABLE `GOODS_RECEIPT_NOTE`
  ADD CONSTRAINT `fk_grn_po` FOREIGN KEY (`po_id`) REFERENCES `PURCHASE_ORDER` (`po_id`),
  ADD CONSTRAINT `fk_grn_received_by` FOREIGN KEY (`received_by`) REFERENCES `EMPLOYEE` (`emp_id`);

--
-- Constraints for table `GOODS_RECEIPT_NOTE_LINE`
--
ALTER TABLE `GOODS_RECEIPT_NOTE_LINE`
  ADD CONSTRAINT `fk_grnl_grn` FOREIGN KEY (`grn_id`) REFERENCES `GOODS_RECEIPT_NOTE` (`grn_id`),
  ADD CONSTRAINT `fk_grnl_iqc` FOREIGN KEY (`iqc_id`) REFERENCES `IQC_INSPECTION` (`iqc_id`),
  ADD CONSTRAINT `fk_grnl_material` FOREIGN KEY (`material_id`) REFERENCES `RAW_MATERIAL` (`material_id`);

--
-- Constraints for table `INVENTORY`
--
ALTER TABLE `INVENTORY`
  ADD CONSTRAINT `fk_inv_fgin` FOREIGN KEY (`fg_in_id`) REFERENCES `FINISHED_GOODS_INBOUND` (`fg_in_id`),
  ADD CONSTRAINT `fk_inv_material` FOREIGN KEY (`material_id`) REFERENCES `RAW_MATERIAL` (`material_id`),
  ADD CONSTRAINT `fk_inv_product` FOREIGN KEY (`product_id`) REFERENCES `PRODUCT` (`product_id`),
  ADD CONSTRAINT `fk_inv_rmin` FOREIGN KEY (`rm_in_id`) REFERENCES `RAW_MATERIAL_INBOUND` (`rm_in_id`);

--
-- Constraints for table `IQC_INSPECTION`
--
ALTER TABLE `IQC_INSPECTION`
  ADD CONSTRAINT `fk_iqc_inspector` FOREIGN KEY (`inspector_id`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_iqc_po_line` FOREIGN KEY (`po_id`,`po_line_no`) REFERENCES `PURCHASE_ORDER_LINE` (`po_id`, `line_no`);

--
-- Constraints for table `LOGISTICS_WAYBILL`
--
ALTER TABLE `LOGISTICS_WAYBILL`
  ADD CONSTRAINT `fk_waybill_do` FOREIGN KEY (`do_id`) REFERENCES `DELIVERY_ORDER` (`do_id`);

--
-- Constraints for table `MANUFACTURING_ORDER`
--
ALTER TABLE `MANUFACTURING_ORDER`
  ADD CONSTRAINT `fk_mo_bom` FOREIGN KEY (`bom_id`) REFERENCES `BOM_HEADER` (`bom_id`),
  ADD CONSTRAINT `fk_mo_planner` FOREIGN KEY (`planner_id`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_mo_product` FOREIGN KEY (`product_id`) REFERENCES `PRODUCT` (`product_id`),
  ADD CONSTRAINT `fk_mo_so` FOREIGN KEY (`so_id`) REFERENCES `SALES_ORDER` (`so_id`);

--
-- Constraints for table `MATERIAL_OUTBOUND_DETAIL`
--
ALTER TABLE `MATERIAL_OUTBOUND_DETAIL`
  ADD CONSTRAINT `fk_mod_inv` FOREIGN KEY (`inventory_id`) REFERENCES `INVENTORY` (`inventory_id`),
  ADD CONSTRAINT `fk_mod_rmout` FOREIGN KEY (`rm_out_id`) REFERENCES `RAW_MATERIAL_OUTBOUND` (`rm_out_id`);

--
-- Constraints for table `MATERIAL_REQUISITION`
--
ALTER TABLE `MATERIAL_REQUISITION`
  ADD CONSTRAINT `fk_mrf_issued_by` FOREIGN KEY (`issued_by`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_mrf_mo` FOREIGN KEY (`mo_id`) REFERENCES `MANUFACTURING_ORDER` (`mo_id`),
  ADD CONSTRAINT `fk_mrf_received_by` FOREIGN KEY (`received_by`) REFERENCES `EMPLOYEE` (`emp_id`);

--
-- Constraints for table `MATERIAL_REQUISITION_LINE`
--
ALTER TABLE `MATERIAL_REQUISITION_LINE`
  ADD CONSTRAINT `fk_mrfl_material` FOREIGN KEY (`material_id`) REFERENCES `RAW_MATERIAL` (`material_id`),
  ADD CONSTRAINT `fk_mrfl_mrf` FOREIGN KEY (`mrf_id`) REFERENCES `MATERIAL_REQUISITION` (`mrf_id`);

--
-- Constraints for table `PURCHASE_ORDER`
--
ALTER TABLE `PURCHASE_ORDER`
  ADD CONSTRAINT `fk_po_buyer` FOREIGN KEY (`buyer_id`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_po_pr` FOREIGN KEY (`pr_id`) REFERENCES `PURCHASE_REQUISITION` (`pr_id`),
  ADD CONSTRAINT `fk_po_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `SUPPLIER` (`supplier_id`);

--
-- Constraints for table `PURCHASE_ORDER_LINE`
--
ALTER TABLE `PURCHASE_ORDER_LINE`
  ADD CONSTRAINT `fk_pol_material` FOREIGN KEY (`material_id`) REFERENCES `RAW_MATERIAL` (`material_id`),
  ADD CONSTRAINT `fk_pol_po` FOREIGN KEY (`po_id`) REFERENCES `PURCHASE_ORDER` (`po_id`);

--
-- Constraints for table `PURCHASE_REQUISITION`
--
ALTER TABLE `PURCHASE_REQUISITION`
  ADD CONSTRAINT `fk_pr_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_pr_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_pr_so` FOREIGN KEY (`so_id`) REFERENCES `SALES_ORDER` (`so_id`);

--
-- Constraints for table `PURCHASE_REQUISITION_LINE`
--
ALTER TABLE `PURCHASE_REQUISITION_LINE`
  ADD CONSTRAINT `fk_prl_material` FOREIGN KEY (`material_id`) REFERENCES `RAW_MATERIAL` (`material_id`),
  ADD CONSTRAINT `fk_prl_pr` FOREIGN KEY (`pr_id`) REFERENCES `PURCHASE_REQUISITION` (`pr_id`);

--
-- Constraints for table `RAW_MATERIAL_INBOUND`
--
ALTER TABLE `RAW_MATERIAL_INBOUND`
  ADD CONSTRAINT `fk_rmin_grn` FOREIGN KEY (`grn_id`) REFERENCES `GOODS_RECEIPT_NOTE` (`grn_id`),
  ADD CONSTRAINT `fk_rmin_pic` FOREIGN KEY (`warehouse_pic_id`) REFERENCES `EMPLOYEE` (`emp_id`);

--
-- Constraints for table `RAW_MATERIAL_OUTBOUND`
--
ALTER TABLE `RAW_MATERIAL_OUTBOUND`
  ADD CONSTRAINT `fk_rmout_amr` FOREIGN KEY (`amr_id`) REFERENCES `ADDITIONAL_MATERIAL_REQUISITION` (`amr_id`),
  ADD CONSTRAINT `fk_rmout_emr` FOREIGN KEY (`emr_id`) REFERENCES `ENGINEERING_MATERIAL_REQUEST` (`emr_id`),
  ADD CONSTRAINT `fk_rmout_mrf` FOREIGN KEY (`mrf_id`) REFERENCES `MATERIAL_REQUISITION` (`mrf_id`),
  ADD CONSTRAINT `fk_rmout_pic` FOREIGN KEY (`warehouse_pic_id`) REFERENCES `EMPLOYEE` (`emp_id`),
  ADD CONSTRAINT `fk_rmout_received_by` FOREIGN KEY (`received_by_id`) REFERENCES `EMPLOYEE` (`emp_id`);

--
-- Constraints for table `SALES_ORDER`
--
ALTER TABLE `SALES_ORDER`
  ADD CONSTRAINT `fk_so_customer` FOREIGN KEY (`customer_id`) REFERENCES `CUSTOMER` (`customer_id`),
  ADD CONSTRAINT `fk_so_sales_rep` FOREIGN KEY (`sales_rep_id`) REFERENCES `EMPLOYEE` (`emp_id`);

--
-- Constraints for table `SALES_ORDER_LINE`
--
ALTER TABLE `SALES_ORDER_LINE`
  ADD CONSTRAINT `fk_sol_product` FOREIGN KEY (`product_id`) REFERENCES `PRODUCT` (`product_id`),
  ADD CONSTRAINT `fk_sol_so` FOREIGN KEY (`so_id`) REFERENCES `SALES_ORDER` (`so_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
