"""Group analysed classes by Hijauku application area."""

AREAS = {
    "MANAGER": ("app\\filament\\manager\\", "Panel Pengelola"),
    "FIELD_STAFF": ("app\\filament\\fieldstaff\\", "Panel Petugas"),
    "CITIZEN": ("app\\filament\\citizen\\", "Panel Warga"),
    "SHARED": ("app\\filament\\shared\\", "Komponen Filament bersama"),
}


def tags_for(fqcn):
    name = fqcn.lower()
    for key, (prefix, label) in AREAS.items():
        if name.startswith(prefix):
            return [key], {key: label}
    if name.startswith("app\\"):
        return ["APP_CORE"], {"APP_CORE": "Action, model, policy, dan komponen aplikasi"}
    return ["PROJECT"], {"PROJECT": "File PHP proyek di luar app/"}
