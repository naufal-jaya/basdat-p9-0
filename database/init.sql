-- =============================================================================
-- Eka Farma Company - PostgreSQL Database Initialization Script
-- =============================================================================

-- Create schema matching config/db.php (unquoted ekaFarmaCompany -> ekafarmacompany)
CREATE SCHEMA IF NOT EXISTS ekafarmacompany;
SET search_path TO ekafarmacompany;

-- =============================================================================
-- 1. MASTER TABLES
-- =============================================================================

CREATE TABLE IF NOT EXISTS obat (
    id VARCHAR(20) PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    harga_beli INTEGER NOT NULL CHECK (harga_beli >= 0),
    harga_jual INTEGER NOT NULL CHECK (harga_jual >= 0),
    tanggal_kadaluwarsa DATE NOT NULL
);

CREATE TABLE IF NOT EXISTS stock (
    id_obat VARCHAR(20) PRIMARY KEY
        REFERENCES obat(id) ON UPDATE CASCADE ON DELETE CASCADE,
    jumlah INTEGER NOT NULL DEFAULT 0 CHECK (jumlah >= 0)
);

CREATE TABLE IF NOT EXISTS pegawai (
    id VARCHAR(20) PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    alamat TEXT NOT NULL,
    no_telp VARCHAR(20) NOT NULL
);

CREATE TABLE IF NOT EXISTS supplier (
    id VARCHAR(20) PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    alamat TEXT NOT NULL,
    email VARCHAR(100),
    no_telp VARCHAR(20)
);

-- Supplier subclasses (ISA hierarchy)
CREATE TABLE IF NOT EXISTS pabrik (
    id_supplier VARCHAR(20) PRIMARY KEY
        REFERENCES supplier(id) ON UPDATE CASCADE ON DELETE CASCADE,
    jenis_produksi VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS distributor (
    id_supplier VARCHAR(20) PRIMARY KEY
        REFERENCES supplier(id) ON UPDATE CASCADE ON DELETE CASCADE,
    wilayah_cakupan VARCHAR(100) NOT NULL,
    jenis_distributor VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS apotek_lain (
    id_supplier VARCHAR(20) PRIMARY KEY
        REFERENCES supplier(id) ON UPDATE CASCADE ON DELETE CASCADE,
    jenis_kerjasama VARCHAR(100) NOT NULL
);

-- =============================================================================
-- 2. TRANSACTION TABLES
-- =============================================================================

CREATE TABLE IF NOT EXISTS transaksi_pembelian (
    id VARCHAR(20) PRIMARY KEY,
    tanggal_waktu TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_pegawai VARCHAR(20) NOT NULL
        REFERENCES pegawai(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    id_supplier VARCHAR(20) NOT NULL
        REFERENCES supplier(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS detail_pembelian (
    id_pembelian VARCHAR(20) NOT NULL
        REFERENCES transaksi_pembelian(id) ON UPDATE CASCADE ON DELETE CASCADE,
    id_obat VARCHAR(20) NOT NULL
        REFERENCES obat(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    jumlah_barang INTEGER NOT NULL CHECK (jumlah_barang > 0),
    total_biaya INTEGER NOT NULL DEFAULT 0 CHECK (total_biaya >= 0),
    PRIMARY KEY (id_pembelian, id_obat)
);

CREATE TABLE IF NOT EXISTS transaksi_penjualan (
    id VARCHAR(20) PRIMARY KEY,
    tanggal_waktu TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_pegawai VARCHAR(20) NOT NULL
        REFERENCES pegawai(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS detail_penjualan (
    id_penjualan VARCHAR(20) NOT NULL
        REFERENCES transaksi_penjualan(id) ON UPDATE CASCADE ON DELETE CASCADE,
    id_obat VARCHAR(20) NOT NULL
        REFERENCES obat(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    jumlah_barang INTEGER NOT NULL CHECK (jumlah_barang > 0),
    total_biaya INTEGER NOT NULL DEFAULT 0 CHECK (total_biaya >= 0),
    PRIMARY KEY (id_penjualan, id_obat)
);

-- =============================================================================
-- 3. VIEWS
-- =============================================================================

CREATE OR REPLACE VIEW view_status_obat AS
SELECT
    id,
    nama,
    tanggal_kadaluwarsa,
    CASE
        WHEN tanggal_kadaluwarsa <= CURRENT_DATE THEN 'EXPIRED'
        WHEN tanggal_kadaluwarsa <= CURRENT_DATE + INTERVAL '30 days' THEN 'NEAR_EXPIRED'
        ELSE 'SAFE'
    END AS status_obat
FROM obat;

-- =============================================================================
-- 4. TRIGGER FUNCTIONS & TRIGGERS
-- =============================================================================

-- Automatically create a stock row when a new drug is added
CREATE OR REPLACE FUNCTION fn_init_stock_obat()
RETURNS TRIGGER AS $$
BEGIN
    INSERT INTO stock (id_obat, jumlah)
    VALUES (NEW.id, 0)
    ON CONFLICT (id_obat) DO NOTHING;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_init_stock_obat ON obat;
CREATE TRIGGER trg_init_stock_obat
AFTER INSERT ON obat
FOR EACH ROW
EXECUTE FUNCTION fn_init_stock_obat();

-- Calculate total_biaya for purchase details
CREATE OR REPLACE FUNCTION fn_calc_total_pembelian()
RETURNS TRIGGER AS $$
DECLARE
    v_harga_beli INTEGER;
BEGIN
    SELECT harga_beli INTO v_harga_beli
    FROM obat
    WHERE id = NEW.id_obat;

    IF v_harga_beli IS NULL THEN
        RAISE EXCEPTION 'Obat with id % not found', NEW.id_obat;
    END IF;

    NEW.total_biaya := NEW.jumlah_barang * v_harga_beli;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_calc_total_pembelian ON detail_pembelian;
CREATE TRIGGER trg_calc_total_pembelian
BEFORE INSERT OR UPDATE ON detail_pembelian
FOR EACH ROW
EXECUTE FUNCTION fn_calc_total_pembelian();

-- Sync stock on purchase detail changes
CREATE OR REPLACE FUNCTION fn_sync_stock_pembelian()
RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        UPDATE stock
        SET jumlah = jumlah + NEW.jumlah_barang
        WHERE id_obat = NEW.id_obat;
        RETURN NEW;
    ELSIF TG_OP = 'DELETE' THEN
        UPDATE stock
        SET jumlah = jumlah - OLD.jumlah_barang
        WHERE id_obat = OLD.id_obat;
        RETURN OLD;
    ELSIF TG_OP = 'UPDATE' THEN
        IF OLD.id_obat = NEW.id_obat THEN
            UPDATE stock
            SET jumlah = jumlah - OLD.jumlah_barang + NEW.jumlah_barang
            WHERE id_obat = NEW.id_obat;
        ELSE
            UPDATE stock
            SET jumlah = jumlah - OLD.jumlah_barang
            WHERE id_obat = OLD.id_obat;

            UPDATE stock
            SET jumlah = jumlah + NEW.jumlah_barang
            WHERE id_obat = NEW.id_obat;
        END IF;
        RETURN NEW;
    END IF;
    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_sync_stock_pembelian ON detail_pembelian;
CREATE TRIGGER trg_sync_stock_pembelian
AFTER INSERT OR UPDATE OR DELETE ON detail_pembelian
FOR EACH ROW
EXECUTE FUNCTION fn_sync_stock_pembelian();

-- Calculate total_biaya for sales details
CREATE OR REPLACE FUNCTION fn_calc_total_penjualan()
RETURNS TRIGGER AS $$
DECLARE
    v_harga_jual INTEGER;
BEGIN
    SELECT harga_jual INTO v_harga_jual
    FROM obat
    WHERE id = NEW.id_obat;

    IF v_harga_jual IS NULL THEN
        RAISE EXCEPTION 'Obat with id % not found', NEW.id_obat;
    END IF;

    NEW.total_biaya := NEW.jumlah_barang * v_harga_jual;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_calc_total_penjualan ON detail_penjualan;
CREATE TRIGGER trg_calc_total_penjualan
BEFORE INSERT OR UPDATE ON detail_penjualan
FOR EACH ROW
EXECUTE FUNCTION fn_calc_total_penjualan();

-- Sync stock on sales detail changes
CREATE OR REPLACE FUNCTION fn_sync_stock_penjualan()
RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        UPDATE stock
        SET jumlah = jumlah - NEW.jumlah_barang
        WHERE id_obat = NEW.id_obat;
        RETURN NEW;
    ELSIF TG_OP = 'DELETE' THEN
        UPDATE stock
        SET jumlah = jumlah + OLD.jumlah_barang
        WHERE id_obat = OLD.id_obat;
        RETURN OLD;
    ELSIF TG_OP = 'UPDATE' THEN
        IF OLD.id_obat = NEW.id_obat THEN
            UPDATE stock
            SET jumlah = jumlah + OLD.jumlah_barang - NEW.jumlah_barang
            WHERE id_obat = NEW.id_obat;
        ELSE
            UPDATE stock
            SET jumlah = jumlah + OLD.jumlah_barang
            WHERE id_obat = OLD.id_obat;

            UPDATE stock
            SET jumlah = jumlah - NEW.jumlah_barang
            WHERE id_obat = NEW.id_obat;
        END IF;
        RETURN NEW;
    END IF;
    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_sync_stock_penjualan ON detail_penjualan;
CREATE TRIGGER trg_sync_stock_penjualan
AFTER INSERT OR UPDATE OR DELETE ON detail_penjualan
FOR EACH ROW
EXECUTE FUNCTION fn_sync_stock_penjualan();
