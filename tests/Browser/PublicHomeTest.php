<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PublicHomeTest extends DuskTestCase
{
    public function test_public_homepage_shows_honest_navigation_and_shared_brand(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->resize(1440, 900)
                ->visit('/')
                ->assertTitle('Hijauku - Adopsi pohon, rawat pertumbuhannya')
                ->assertSee('Kenali dan Dukung Perawatan Pohon di Sekitarmu')
                ->assertSeeLink('Katalog Pohon')
                ->clickLink('Jelajahi Pohon')
                ->assertScript('location.hash === "#katalog"')
                ->assertSee('Jenis Pohon Tersedia')
                ->click('main a[href="#langkah"]')
                ->assertScript('location.hash === "#langkah"')
                ->assertSeeLink('Kegiatan Warga')
                ->assertSee('Ajukan Adopsi')
                ->assertAttribute('header img', 'src', url('/images/hijauku-logo.png'))
                ->assertScript('document.querySelector("header img").naturalWidth > 0')
                ->assertScript('document.querySelector("main a[href=\"#langkah\"]") !== null')
                ->assertScript('document.querySelector("#kegiatan a").pathname === "/login"')
                ->resize(390, 844)
                ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
                ->click('.hijauku-mobile-nav summary')
                ->assertVisible('.hijauku-mobile-nav nav')
                ->click('.hijauku-mobile-nav nav a[href$="#langkah"]')
                ->assertScript('location.hash === "#langkah"')
                ->assertScript('!document.querySelector(".hijauku-mobile-nav").open')
                ->visit('/login')
                ->assertVisible('h1')
                ->assertSeeIn('h1', 'Masuk ke akun')
                ->assertAttribute('header img', 'src', url('/images/hijauku-logo.png'));
        });
    }
}
