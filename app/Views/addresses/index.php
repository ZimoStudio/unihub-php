
<?php
$base = '/unihub-php';
$addresses = $addresses ?? [];
?>

<div class="addresses-page">
    <div class="addresses-header">
        <div>
            <h1>Alamat Saya</h1>
            <p>Urus alamat penghantaran untuk pembelian UniHub.</p>
        </div>
    </div>

    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="address-alert success">
            <?= htmlspecialchars($_SESSION['flash_success']) ?>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="address-alert error">
            <?= htmlspecialchars($_SESSION['flash_error']) ?>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <section class="address-section">
        <div class="address-section-heading">
            <h2>Alamat tersimpan</h2>
            <span><?= count($addresses) ?> alamat</span>
        </div>

        <?php if (empty($addresses)): ?>
            <div class="address-empty">
                <h3>Belum ada alamat disimpan</h3>
                <p>Tambah alamat supaya checkout Delivery lebih mudah.</p>
            </div>
        <?php else: ?>
            <div class="address-list">
                <?php foreach ($addresses as $addressItem): ?>
                    <details class="address-card">
                        <summary>
                            <div class="address-card-main">
                                <div class="address-card-title">
                                    <strong>
                                        <?= htmlspecialchars($addressItem['label']) ?>
                                    </strong>

                                    <?php if ((int) $addressItem['is_default'] === 1): ?>
                                        <span class="address-default">Utama</span>
                                    <?php endif; ?>
                                </div>

                                <p>
                                    <?= htmlspecialchars($addressItem['recipient_name']) ?>
                                    ·
                                    <?= htmlspecialchars($addressItem['phone']) ?>
                                </p>

                                <p class="address-preview">
                                    <?= htmlspecialchars($addressItem['address_line']) ?>,
                                    <?= htmlspecialchars($addressItem['postcode']) ?>
                                    <?= htmlspecialchars($addressItem['city']) ?>,
                                    <?= htmlspecialchars($addressItem['state']) ?>
                                </p>
                            </div>

                            <span class="address-edit-label">Edit</span>
                        </summary>

                        <div class="address-edit-form">
                            <form
                                method="POST"
                                action="<?= $base ?>/addresses/update/<?= (int) $addressItem['id'] ?>"
                            >
                                <?= csrf_field() ?>

                                <div class="address-form-grid">
                                    <label>
                                        Label alamat
                                        <input
                                            type="text"
                                            name="label"
                                            maxlength="50"
                                            value="<?= htmlspecialchars($addressItem['label']) ?>"
                                            required
                                        >
                                    </label>

                                    <label>
                                        Nama penerima
                                        <input
                                            type="text"
                                            name="recipient_name"
                                            maxlength="150"
                                            value="<?= htmlspecialchars($addressItem['recipient_name']) ?>"
                                            required
                                        >
                                    </label>

                                    <label>
                                        Nombor telefon
                                        <input
                                            type="tel"
                                            name="phone"
                                            maxlength="30"
                                            value="<?= htmlspecialchars($addressItem['phone']) ?>"
                                            required
                                        >
                                    </label>

                                    <label class="full-width">
                                        Alamat penuh
                                        <textarea
                                            name="address_line"
                                            rows="3"
                                            required
                                        ><?= htmlspecialchars($addressItem['address_line']) ?></textarea>
                                    </label>

                                    <label>
                                        Poskod
                                        <input
                                            type="text"
                                            name="postcode"
                                            maxlength="10"
                                            value="<?= htmlspecialchars($addressItem['postcode']) ?>"
                                            required
                                        >
                                    </label>

                                    <label>
                                        Bandar
                                        <input
                                            type="text"
                                            name="city"
                                            maxlength="100"
                                            value="<?= htmlspecialchars($addressItem['city']) ?>"
                                            required
                                        >
                                    </label>

                                    <label>
                                        Negeri
                                        <input
                                            type="text"
                                            name="state"
                                            maxlength="100"
                                            value="<?= htmlspecialchars($addressItem['state']) ?>"
                                            required
                                        >
                                    </label>
                                </div>

                                <label class="address-default-option">
                                    <input
                                        type="checkbox"
                                        name="is_default"
                                        value="1"
                                        <?= (int) $addressItem['is_default'] === 1 ? 'checked' : '' ?>
                                    >
                                    Jadikan alamat utama
                                </label>

                                <div class="address-form-actions">
                                    <button type="submit" class="address-primary-btn">
                                        Simpan perubahan
                                    </button>
                                </div>
                            </form>

                            <form
                                method="POST"
                                action="<?= $base ?>/addresses/delete/<?= (int) $addressItem['id'] ?>"
                                onsubmit="return confirm('Anda pasti mahu memadam alamat ini?')"
                            >
                                <?= csrf_field() ?>
                                <button type="submit" class="address-delete-btn">
                                    Padam alamat
                                </button>
                            </form>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="address-section">
        <div class="address-section-heading">
            <h2>Tambah alamat baharu</h2>
        </div>

        <form method="POST" action="<?= $base ?>/addresses" class="address-create-form">
            <?= csrf_field() ?>

            <div class="address-form-grid">
                <label>
                    Label alamat
                    <input
                        type="text"
                        name="label"
                        placeholder="Contoh: Rumah, Kolej, Rumah Keluarga"
                        maxlength="50"
                        value="Rumah"
                        required
                    >
                </label>

                <label>
                    Nama penerima
                    <input
                        type="text"
                        name="recipient_name"
                        placeholder="Nama penuh penerima"
                        maxlength="150"
                        required
                    >
                </label>

                <label>
                    Nombor telefon
                    <input
                        type="tel"
                        name="phone"
                        placeholder="Contoh: 0123456789"
                        maxlength="30"
                        required
                    >
                </label>

                <label class="full-width">
                    Alamat penuh
                    <textarea
                        name="address_line"
                        rows="3"
                        placeholder="Nombor rumah, nama jalan, taman atau kawasan"
                        required
                    ></textarea>
                </label>

                <label>
                    Poskod
                    <input
                        type="text"
                        name="postcode"
                        maxlength="10"
                        placeholder="Contoh: 18500"
                        required
                    >
                </label>

                <label>
                    Bandar
                    <input
                        type="text"
                        name="city"
                        maxlength="100"
                        placeholder="Contoh: Machang"
                        required
                    >
                </label>

                <label>
                    Negeri
                    <input
                        type="text"
                        name="state"
                        maxlength="100"
                        placeholder="Contoh: Kelantan"
                        required
                    >
                </label>
            </div>

            <label class="address-default-option">
                <input
                    type="checkbox"
                    name="is_default"
                    value="1"
                    <?= empty($addresses) ? 'checked' : '' ?>
                >
                Jadikan alamat utama
            </label>

            <button type="submit" class="address-primary-btn">
                + Simpan alamat
            </button>
        </form>
    </section>
</div>

<style>
.addresses-page {
    max-width: 1050px;
    margin: 0 auto;
    padding: 32px 24px 60px;
    color: #1e2125;
}

.addresses-header {
    margin-bottom: 30px;
}

.addresses-header h1 {
    margin: 0 0 8px;
    font-size: 30px;
    font-weight: 700;
}

.addresses-header p,
.address-card p {
    color: #68717d;
}

.address-section {
    margin-bottom: 30px;
    padding: 24px;
    background: #fff;
    border: 1px solid #e5e9f0;
    border-radius: 14px;
}

.address-section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 20px;
}

.address-section-heading h2 {
    margin: 0;
    font-size: 19px;
}

.address-section-heading span {
    color: #68717d;
    font-size: 13px;
}

.address-list {
    display: grid;
    gap: 12px;
}

.address-card {
    border: 1px solid #e5e9f0;
    border-radius: 10px;
    overflow: hidden;
}

.address-card summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 18px;
    cursor: pointer;
    list-style: none;
}

.address-card summary::-webkit-details-marker {
    display: none;
}

.address-card-main {
    min-width: 0;
}

.address-card-title {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.address-card-title strong {
    font-size: 15px;
}

.address-default {
    padding: 4px 8px;
    border-radius: 5px;
    background: #fff8d8;
    color: #806600;
    font-size: 11px;
    font-weight: 700;
}

.address-card p {
    margin: 7px 0 0;
    font-size: 13px;
}

.address-preview {
    overflow-wrap: anywhere;
}

.address-edit-label {
    flex-shrink: 0;
    color: #006be6;
    font-size: 13px;
    font-weight: 600;
}

.address-edit-form {
    padding: 20px;
    border-top: 1px solid #e5e9f0;
    background: #fafbfd;
}

.address-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.address-form-grid label {
    display: grid;
    gap: 7px;
    font-size: 13px;
    font-weight: 600;
}

.address-form-grid input,
.address-form-grid textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 11px 12px;
    border: 1px solid #dce2ea;
    border-radius: 8px;
    background: #fff;
    color: #1e2125;
    font: inherit;
    font-weight: 400;
}

.address-form-grid input:focus,
.address-form-grid textarea:focus {
    outline: 2px solid #b9d8ff;
    border-color: #006be6;
}

.full-width {
    grid-column: 1 / -1;
}

.address-default-option {
    display: flex;
    align-items: center;
    gap: 9px;
    margin: 18px 0;
    font-size: 13px;
}

.address-primary-btn,
.address-delete-btn {
    padding: 11px 17px;
    border: 0;
    border-radius: 8px;
    cursor: pointer;
    font: inherit;
    font-weight: 600;
}

.address-primary-btn {
    background: #006be6;
    color: white;
}

.address-delete-btn {
    margin-top: 16px;
    background: #fff0f0;
    color: #c62828;
}

.address-form-actions {
    margin-top: 18px;
}

.address-empty {
    padding: 30px 15px;
    text-align: center;
}

.address-empty h3 {
    margin: 0 0 8px;
}

.address-empty p {
    margin: 0;
    color: #68717d;
    font-size: 14px;
}

.address-alert {
    margin-bottom: 18px;
    padding: 13px 16px;
    border-radius: 8px;
    font-size: 14px;
}

.address-alert.success {
    background: #eaf8ef;
    color: #216b3b;
}

.address-alert.error {
    background: #fff0f0;
    color: #b42318;
}

@media (max-width: 640px) {
    .addresses-page {
        padding: 24px 15px 40px;
    }

    .address-section {
        padding: 17px;
    }

    .address-form-grid {
        grid-template-columns: 1fr;
    }

    .full-width {
        grid-column: auto;
    }
}
</style>
