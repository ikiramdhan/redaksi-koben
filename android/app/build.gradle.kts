import java.util.Properties

plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
}

val versi = Properties().apply { rootProject.file("versi.properties").inputStream().use { load(it) } }
val kunci = System.getenv("KUNCI_FILE")

android {
    namespace = "id.kobennews.redaksi"
    compileSdk = 34

    defaultConfig {
        applicationId = "id.kobennews.redaksi"
        minSdk = 24
        targetSdk = 34
        versionCode = versi.getProperty("kode").toInt()
        versionName = versi.getProperty("versi")
    }

    signingConfigs {
        if (kunci != null) create("rilis") {
            storeFile = file(kunci)
            storeType = "PKCS12"
            storePassword = System.getenv("KUNCI_SANDI")
            keyAlias = "koben"
            keyPassword = System.getenv("KUNCI_SANDI")
        }
    }

    buildTypes {
        release {
            isMinifyEnabled = true
            proguardFiles(getDefaultProguardFile("proguard-android-optimize.txt"), "proguard-rules.pro")
            if (kunci != null) signingConfig = signingConfigs.getByName("rilis")
        }
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }
    kotlinOptions { jvmTarget = "17" }
    lint { abortOnError = true; checkReleaseBuilds = true }
}
