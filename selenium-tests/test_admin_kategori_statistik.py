import os
import time
import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import Select, WebDriverWait


BASE_URL = os.getenv("BASE_URL", "http://127.0.0.1:8000")
ADMIN_EMAIL = os.getenv("ADMIN_EMAIL", "admin@bisakerja.local")
ADMIN_PASSWORD = os.getenv("ADMIN_PASSWORD", "GantiPasswordAdmin123!")


@pytest.fixture
def driver():
    browser = webdriver.Chrome()
    browser.maximize_window()
    yield browser
    browser.quit()


def login_as_admin(driver):
    driver.get(f"{BASE_URL}/login")
    wait = WebDriverWait(driver, 10)

    login_input = wait.until(EC.visibility_of_element_located((By.ID, "login")))
    password_input = driver.find_element(By.ID, "kata_sandi")

    login_input.clear()
    login_input.send_keys(ADMIN_EMAIL)
    password_input.clear()
    password_input.send_keys(ADMIN_PASSWORD)

    driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()
    wait.until(EC.url_contains("/admin/dashboard"))


def test_admin_crud_kategori_dan_integrasi_statistik_dashboard(driver):
    wait = WebDriverWait(driver, 10)
    unique_suffix = str(int(time.time()))
    created_name = f"Kategori E2E {unique_suffix}"
    updated_name = f"Kategori Update {unique_suffix}"

    # 1. Login sebagai Admin dan verifikasi Dashboard Admin & ringkasan statistik
    login_as_admin(driver)
    wait.until(
        EC.visibility_of_element_located(
            (By.CSS_SELECTOR, "[data-testid='category-statistics-panel']")
        )
    )
    assert "Dashboard Admin" in driver.page_source
    assert "Statistik Lowongan Aktif per Kategori" in driver.page_source

    # 2. Navigasi ke halaman CRUD Kategori Pekerjaan melalui sidebar
    kategori_link = wait.until(
        EC.element_to_be_clickable((By.LINK_TEXT, "Kategori Pekerjaan"))
    )
    kategori_link.click()
    wait.until(EC.url_contains("/admin/kategori"))
    assert "Manajemen Kategori Pekerjaan" in driver.page_source

    # 3. Tambah kategori baru
    driver.find_element(By.ID, "create_nama_kategori").send_keys(created_name)
    driver.find_element(By.ID, "create_deskripsi").send_keys(
        "Deskripsi uji Selenium end-to-end"
    )
    Select(driver.find_element(By.ID, "create_status_kategori")).select_by_value("aktif")
    driver.find_element(By.ID, "btn-create-category").click()

    wait.until(EC.visibility_of_element_located((By.ID, "category-success-alert")))
    assert created_name in driver.find_element(By.ID, "category-table").text

    # 4. Cek integrasi kategori baru di Dashboard Admin
    driver.find_element(By.LINK_TEXT, "Lihat di Dashboard").click()
    wait.until(EC.url_contains("/admin/dashboard"))
    dashboard_table = wait.until(
        EC.visibility_of_element_located((By.ID, "dashboard-category-stats-table"))
    )
    assert created_name in dashboard_table.text

    # 5. Kembali ke halaman Kategori dan ubah kategori tersebut
    driver.find_element(By.LINK_TEXT, "Kategori Pekerjaan").click()
    wait.until(EC.url_contains("/admin/kategori"))

    row = wait.until(
        EC.presence_of_element_located(
            (By.XPATH, f"//table[@id='category-table']//tr[contains(., '{created_name}')]")
        )
    )
    row.find_element(By.CSS_SELECTOR, ".btn-edit").click()

    edit_name_input = wait.until(
        EC.visibility_of_element_located((By.ID, "edit_nama_kategori"))
    )
    edit_name_input.clear()
    edit_name_input.send_keys(updated_name)
    Select(driver.find_element(By.ID, "edit_status_kategori")).select_by_value("nonaktif")
    driver.find_element(By.ID, "btn-update-category").click()

    wait.until(EC.visibility_of_element_located((By.ID, "category-success-alert")))
    assert updated_name in driver.find_element(By.ID, "category-table").text

    # 6. Hapus kategori uji agar data tetap bersih
    updated_row = wait.until(
        EC.presence_of_element_located(
            (By.XPATH, f"//table[@id='category-table']//tr[contains(., '{updated_name}')]")
        )
    )
    updated_row.find_element(By.CSS_SELECTOR, ".btn-delete").click()
    wait.until(EC.alert_is_present())
    driver.switch_to.alert.accept()

    wait.until(EC.visibility_of_element_located((By.ID, "category-success-alert")))
    assert updated_name not in driver.find_element(By.ID, "category-table").text
