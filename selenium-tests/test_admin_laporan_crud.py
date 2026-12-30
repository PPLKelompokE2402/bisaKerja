import os
import time
from pathlib import Path

import pytest
from selenium import webdriver
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import Select, WebDriverWait


BASE_URL = os.getenv("BASE_URL", "http://127.0.0.1:8000")
ADMIN_EMAIL = os.getenv("ADMIN_EMAIL", "admin@bisakerja.local")
ADMIN_PASSWORD = os.getenv("ADMIN_PASSWORD", "GantiPasswordAdmin123!")
NON_ADMIN_EMAIL = os.getenv("NON_ADMIN_EMAIL", "pencari.uji@bisakerja.local")
NON_ADMIN_PASSWORD = os.getenv("NON_ADMIN_PASSWORD", "PasswordUji123!")

SCREENSHOT_DIR = Path(__file__).resolve().parent / "screenshots"
SCREENSHOT_DIR.mkdir(parents=True, exist_ok=True)


def save_screenshot(driver, filename):
    driver.save_screenshot(str(SCREENSHOT_DIR / filename))


@pytest.fixture
def driver():
    options = Options()
    if os.getenv("HEADLESS", "1") == "1":
        options.add_argument("--headless=new")
    options.add_argument("--window-size=1440,960")
    options.add_argument("--no-sandbox")
    options.add_argument("--disable-dev-shm-usage")

    browser = webdriver.Chrome(options=options)
    yield browser
    browser.quit()


def login_as(driver, email, password, expected_url_fragment):
    driver.get(f"{BASE_URL}/login")
    wait = WebDriverWait(driver, 15)

    login_input = wait.until(EC.visibility_of_element_located((By.ID, "login")))
    password_input = driver.find_element(By.ID, "kata_sandi")

    login_input.clear()
    login_input.send_keys(email)
    password_input.clear()
    password_input.send_keys(password)

    driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()

    # Halaman login bisaKerja menampilkan JS alert("Login berhasil.") sebelum redirect
    try:
        alert = WebDriverWait(driver, 5).until(EC.alert_is_present())
        alert.accept()
    except Exception:
        pass

    wait.until(EC.url_contains(expected_url_fragment))


def open_report_list(driver, tab="akun"):
    wait = WebDriverWait(driver, 15)
    driver.get(f"{BASE_URL}/admin/laporan?tab={tab}")
    table_id = "account-reports-table" if tab == "akun" else "worker-reports-table"
    return wait.until(EC.visibility_of_element_located((By.ID, table_id)))


def find_row_by_text(driver, table_id, text):
    wait = WebDriverWait(driver, 15)
    return wait.until(
        EC.presence_of_element_located(
            (By.XPATH, f"//table[@id='{table_id}']//tbody/tr[contains(., \"{text}\")]")
        )
    )


def test_tc_us16_01_01_admin_melihat_daftar_dan_filter_laporan(driver):
    """TC-US16-01-01 (Positive): Admin login, buka /admin/laporan, verifikasi daftar & filter."""
    wait = WebDriverWait(driver, 15)
    login_as(driver, ADMIN_EMAIL, ADMIN_PASSWORD, "/admin/dashboard")

    laporan_link = wait.until(EC.element_to_be_clickable((By.LINK_TEXT, "Laporan Pengguna")))
    laporan_link.click()
    wait.until(EC.url_contains("/admin/laporan"))

    table = wait.until(EC.visibility_of_element_located((By.ID, "account-reports-table")))
    assert "[UJI-US16] Meminta biaya administrasi awal" in table.text
    assert "Menunggu" in table.text
    assert "Diproses" in table.text
    assert "Selesai" in table.text
    assert "Ditolak" in table.text

    # Filter status ke 'ditolak'
    Select(driver.find_element(By.ID, "report-status-filter")).select_by_value("ditolak")
    driver.find_element(By.ID, "btn-filter-akun").click()
    wait.until(EC.url_contains("status=ditolak"))

    filtered_table = wait.until(EC.visibility_of_element_located((By.ID, "account-reports-table")))
    assert "[UJI-US16] Laporan tanpa indikasi pelanggaran" in filtered_table.text
    assert "[UJI-US16] Laporan Spam Uji Hapus" not in filtered_table.text
    save_screenshot(driver, "01_tc_us16_01_01_daftar_dan_filter.png")


def test_tc_us16_01_02_admin_melihat_detail_dan_bukti_laporan_pekerja(driver):
    """TC-US16-01-02 (Positive): Buka detail laporan akun & laporan pekerja yang memiliki bukti."""
    wait = WebDriverWait(driver, 15)
    login_as(driver, ADMIN_EMAIL, ADMIN_PASSWORD, "/admin/dashboard")

    # Cek detail laporan akun
    open_report_list(driver, "akun")
    row_akun = find_row_by_text(driver, "account-reports-table", "[UJI-US16] Meminta biaya administrasi awal")
    row_akun.find_element(By.LINK_TEXT, "Lihat detail").click()
    wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "[data-testid='detail-report-reason']")))

    assert "Budi Pencari Uji" in driver.page_source
    assert "Toko Maju Uji" in driver.page_source
    assert "[UJI-US16] Meminta biaya administrasi awal" in driver.page_source
    assert driver.find_element(By.CSS_SELECTOR, "[data-testid='report-proof-link']").is_displayed()

    # Cek detail laporan pekerja berbukti
    open_report_list(driver, "pekerja")
    row_pekerja = find_row_by_text(driver, "worker-reports-table", "[UJI-US16] Keterlambatan pengantaran berulang")
    row_pekerja.find_element(By.LINK_TEXT, "Lihat detail").click()
    wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "[data-testid='detail-worker-report-reason']")))

    assert "Toko Maju Uji" in driver.page_source
    assert "Budi Pencari Uji" in driver.page_source
    assert "[UJI-US16] Keterlambatan pengantaran berulang" in driver.page_source
    proof_link = wait.until(EC.visibility_of_element_located((By.CSS_SELECTOR, "[data-testid='worker-proof-link']")))
    assert "bukti-laporan" in proof_link.get_attribute("href")
    save_screenshot(driver, "02_tc_us16_01_02_detail_dan_bukti_pekerja.png")


def test_tc_us16_01_03_non_admin_ditolak_akses_laporan(driver):
    """TC-US16-01-03 (Negative): Login sebagai non-admin lalu akses langsung /admin/laporan."""
    login_as(driver, NON_ADMIN_EMAIL, NON_ADMIN_PASSWORD, "/lowongan")
    driver.get(f"{BASE_URL}/admin/laporan")
    time.sleep(0.5)

    page_text = driver.page_source.lower()
    assert "daftar laporan akun" not in page_text
    assert ("403" in page_text or "forbidden" in page_text or "/login" in driver.current_url)
    save_screenshot(driver, "03_tc_us16_01_03_non_admin_ditolak.png")


def test_tc_us16_02_01_tambah_catatan_tindak_lanjut_valid(driver):
    """TC-US16-02-01 (Positive): Tambah catatan tindak lanjut valid & cek muncul di riwayat."""
    wait = WebDriverWait(driver, 15)
    login_as(driver, ADMIN_EMAIL, ADMIN_PASSWORD, "/admin/dashboard")
    open_report_list(driver, "akun")

    row = find_row_by_text(driver, "account-reports-table", "[UJI-US16] Alamat kerja tidak sesuai iklan")
    row.find_element(By.LINK_TEXT, "Lihat detail").click()
    wait.until(EC.visibility_of_element_located((By.ID, "catatan-tindak-lanjut")))

    note_text = f"Catatan verifikasi Selenium {int(time.time())}: klarifikasi sudah diterima."
    driver.find_element(By.ID, "catatan-tindak-lanjut").send_keys(note_text)
    Select(driver.find_element(By.ID, "keputusan-tindakan")).select_by_value("peringatan")
    driver.find_element(By.ID, "btn-save-note").click()

    alert = wait.until(EC.visibility_of_element_located((By.ID, "report-success-alert")))
    assert "Catatan tindak lanjut berhasil ditambahkan" in alert.text
    history = wait.until(EC.visibility_of_element_located((By.ID, "followup-history")))
    assert note_text in history.text
    save_screenshot(driver, "04_tc_us16_02_01_tambah_catatan_valid.png")


def test_tc_us16_02_02_validasi_catatan_kosong(driver):
    """TC-US16-02-02 (Negative): Submit form catatan kosong memunculkan pesan validasi wajib diisi."""
    wait = WebDriverWait(driver, 15)
    login_as(driver, ADMIN_EMAIL, ADMIN_PASSWORD, "/admin/dashboard")
    open_report_list(driver, "akun")

    row = find_row_by_text(driver, "account-reports-table", "[UJI-US16] Alamat kerja tidak sesuai iklan")
    row.find_element(By.LINK_TEXT, "Lihat detail").click()
    wait.until(EC.visibility_of_element_located((By.ID, "catatan-tindak-lanjut")))

    driver.find_element(By.ID, "catatan-tindak-lanjut").clear()
    driver.find_element(By.ID, "btn-save-note").click()

    error_el = wait.until(EC.visibility_of_element_located((By.ID, "catatan-error")))
    assert "wajib diisi" in error_el.text.lower()
    save_screenshot(driver, "05_tc_us16_02_02_validasi_catatan_kosong.png")


def test_tc_us16_03_01_update_status_selesai_dan_nonaktifkan_lowongan(driver):
    """TC-US16-03-01 (Positive): Ubah status ke Selesai dengan sanksi nonaktifkan_lowongan."""
    wait = WebDriverWait(driver, 15)
    login_as(driver, ADMIN_EMAIL, ADMIN_PASSWORD, "/admin/dashboard")
    open_report_list(driver, "akun")

    row = find_row_by_text(driver, "account-reports-table", "[UJI-US16] Meminta biaya administrasi awal")
    row.find_element(By.LINK_TEXT, "Lihat detail").click()
    wait.until(EC.visibility_of_element_located((By.ID, "status-laporan")))

    Select(driver.find_element(By.ID, "status-laporan")).select_by_value("ditindaklanjuti")
    Select(driver.find_element(By.ID, "tindakan-sanksi")).select_by_value("nonaktifkan_lowongan")
    driver.find_element(By.ID, "btn-save-status").click()

    alert = wait.until(EC.visibility_of_element_located((By.ID, "report-success-alert")))
    assert "Status laporan berhasil diperbarui" in alert.text
    assert driver.find_element(By.CSS_SELECTOR, "[data-testid='detail-report-status']").text.strip() == "Selesai"
    assert driver.find_element(By.CSS_SELECTOR, "[data-testid='vacancy-status']").text.strip() == "ditutup"
    save_screenshot(driver, "06_tc_us16_03_01_selesai_nonaktifkan_lowongan.png")


def test_tc_us16_03_02_update_status_ditolak_objek_tetap_aktif(driver):
    """TC-US16-03-02 (Positive): Ubah status ke Ditolak, objek terlapor tetap aktif."""
    wait = WebDriverWait(driver, 15)
    login_as(driver, ADMIN_EMAIL, ADMIN_PASSWORD, "/admin/dashboard")
    open_report_list(driver, "akun")

    row = find_row_by_text(driver, "account-reports-table", "[UJI-US16] Laporan tanpa indikasi pelanggaran")
    row.find_element(By.LINK_TEXT, "Lihat detail").click()
    wait.until(EC.visibility_of_element_located((By.ID, "status-laporan")))

    Select(driver.find_element(By.ID, "status-laporan")).select_by_value("ditolak")
    Select(driver.find_element(By.ID, "tindakan-sanksi")).select_by_value("tidak_ada")
    driver.find_element(By.ID, "btn-save-status").click()

    alert = wait.until(EC.visibility_of_element_located((By.ID, "report-success-alert")))
    assert "Status laporan berhasil diperbarui" in alert.text
    assert driver.find_element(By.CSS_SELECTOR, "[data-testid='detail-report-status']").text.strip() == "Ditolak"
    assert driver.find_element(By.CSS_SELECTOR, "[data-testid='provider-account-status']").text.strip() == "aktif"
    assert driver.find_element(By.CSS_SELECTOR, "[data-testid='vacancy-status']").text.strip() == "aktif"
    save_screenshot(driver, "07_tc_us16_03_02_ditolak_tetap_aktif.png")


def test_tc_us16_04_02_batal_hapus_laporan_spam(driver):
    """TC-US16-04-02 (Negative): Klik Hapus lalu Batal di modal, data tetap ada."""
    wait = WebDriverWait(driver, 15)
    login_as(driver, ADMIN_EMAIL, ADMIN_PASSWORD, "/admin/dashboard")
    open_report_list(driver, "akun")

    row = find_row_by_text(driver, "account-reports-table", "[UJI-US16] Laporan Spam Uji Hapus")
    row.find_element(By.CSS_SELECTOR, ".js-open-delete-modal").click()

    wait.until(EC.visibility_of_element_located((By.ID, "delete-report-modal")))
    save_screenshot(driver, "08_tc_us16_04_02_modal_batal_hapus.png")

    driver.find_element(By.ID, "btn-cancel-delete").click()
    wait.until(EC.invisibility_of_element_located((By.ID, "delete-report-modal")))

    table = driver.find_element(By.ID, "account-reports-table")
    assert "[UJI-US16] Laporan Spam Uji Hapus" in table.text


def test_tc_us16_04_01_hapus_laporan_spam_konfirmasi(driver):
    """TC-US16-04-01 (Positive): Klik Hapus lalu Ya, Hapus di modal, data hilang."""
    wait = WebDriverWait(driver, 15)
    login_as(driver, ADMIN_EMAIL, ADMIN_PASSWORD, "/admin/dashboard")
    open_report_list(driver, "akun")

    row = find_row_by_text(driver, "account-reports-table", "[UJI-US16] Laporan Spam Uji Hapus")
    row.find_element(By.CSS_SELECTOR, ".js-open-delete-modal").click()

    wait.until(EC.visibility_of_element_located((By.ID, "delete-report-modal")))
    driver.find_element(By.ID, "btn-confirm-delete").click()

    alert = wait.until(EC.visibility_of_element_located((By.ID, "report-success-alert")))
    assert "berhasil dihapus" in alert.text.lower()

    table = wait.until(EC.visibility_of_element_located((By.ID, "account-reports-table")))
    assert "[UJI-US16] Laporan Spam Uji Hapus" not in table.text
    save_screenshot(driver, "09_tc_us16_04_01_hapus_laporan_sukses.png")
