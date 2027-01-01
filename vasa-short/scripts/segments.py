# prints the render segments: split at every cut, none longer than 60 frames
CUTS = [0, 76, 103, 161, 244, 330, 358, 381, 455, 503, 576, 604, 639, 663, 695, 708, 720, 732, 744, 799, 858, 929, 963, 981, 1004, 1046, 1170, 1204, 1232, 1300, 1532, 1638, 1800, 1845, 1935, 2061]
for a, b in zip(CUTS, CUTS[1:]):
    n = -(-(b - a) // 60)
    for k in range(n):
        print(f"{a + (b - a) * k // n}-{a + (b - a) * (k + 1) // n - 1}")
