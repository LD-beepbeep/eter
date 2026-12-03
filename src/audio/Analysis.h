// Hangelemzés az ütemezőhöz: tempó (BPM) és hangnem becslése a fájlból.
#pragma once
#include <atomic>
#include <cstdint>
#include <string>

namespace eter {

// A szám tempója ütésszám/percben (60–200), a közepe körüli legfeljebb egy perc alapján. 0, ha nem állapítható meg
// (például beszéd, vagy nincs határozott ütem). `cancel` igazra állítva megszakítható.
double estimateBpm(const std::string &path, const std::atomic<bool> &cancel);

// A szám hangneme (core/MusicKey.h kódolás: 1–24; 0, ha nem állapítható meg, például beszéd vagy zaj).
// Kromagram (a 12 hangosztály energiája) a szám közepe körüli legfeljebb két percből, összevetve a dúr és moll
// hangnemprofilokkal. confidence: a legjobb és a második legjobb egyezés különbsége (0 … 1).
int estimateKey(const std::string &path, const std::atomic<bool> &cancel, double *confidence = nullptr);

// Az intró vége (ahol az ének belép), ezredmásodpercben a fájl elejétől; 0, ha nem található (például az ének
// rögtön indul, vagy nincs határozott váltás). Csak becslés: javaslatként kezelendő. bpm > 0: a talált pontot a
// legközelebbi erős ütéshez igazítja. A szám első legfeljebb 90 másodpercét (és legfeljebb a 60%-át) nézi.
// A becslés: sávonkénti hangerő (16 sáv) változása a pont előtti és utáni 3 mp között, és ahol az ének sávja
// (250–3500 Hz) a középen szóló (nem oldalra keverő) hangban megerősödik.
int64_t estimateIntroMs(const std::string &path, double bpm, const std::atomic<bool> &cancel, std::string *debug = nullptr);
} // namespace eter
