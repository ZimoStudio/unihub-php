<section class="auth-wrap">

    <div class="auth-intro">

        <span class="eyebrow">
            WELCOME BACK
        </span>

        <h1>
            Log masuk ke UniHub.
        </h1>

        <p>
            Gunakan akaun UniHub sedia ada
            untuk mengakses marketplace.
        </p>

    </div>

    <form class="auth-card"
          method="POST"
          action="/unihub-php/login">

        <?= csrf_field() ?>

        <h2>Log masuk</h2>

        <label for="email">
            Emel
        </label>

        <input
            id="email"
            name="email"
            type="email"
            autocomplete="email"
            placeholder="nama@contoh.com"
            required
        >

        <label for="password">
            Kata laluan
        </label>

        <input
            id="password"
            name="password"
            type="password"
            autocomplete="current-password"
            placeholder="Masukkan kata laluan"
            required
        >
        
        <button
        class="button button-primary button-full"
        type="submit">
        
        Log masuk
        
    </button>
    
    <p class="auth-switch">
        <a href="/unihub-php/forgot-password">
            Forgot password?
        </a>
    </p>

        <p class="form-note">
            Pendaftaran, reset kata laluan dan
            pengesahan pelajar akan disambungkan
            dalam milestone Authentication.
        </p>

    </form>

</section>