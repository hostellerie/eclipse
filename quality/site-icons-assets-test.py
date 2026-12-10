#!/usr/bin/env python3
"""Validate packaged raster icon dimensions, CRCs and decoded scanlines."""
from pathlib import Path
import struct
import zlib

root = Path(__file__).resolve().parents[1] / 'eclipse' / 'images'
def png(data, size):
    assert data[:8] == b'\x89PNG\r\n\x1a\n'
    pos = 8
    payload = b''
    while pos < len(data):
        length = struct.unpack_from('>I', data, pos)[0]
        kind = data[pos+4:pos+8]
        body = data[pos+8:pos+8+length]
        assert zlib.crc32(kind+body) == struct.unpack_from('>I', data, pos+8+length)[0]
        if kind == b'IHDR':
            assert struct.unpack('>IIBBBBB', body) == (size,size,8,6,0,0,0)
        if kind == b'IDAT':
            payload += body
        pos += 12+length
        if kind == b'IEND':
            break
    assert pos == len(data)
    raw = zlib.decompress(payload)
    assert len(raw) == size*(1+4*size)
    assert all(raw[i*(1+4*size)] == 1 for i in range(size))
    # Undo Sub filtering, verify transparent corner and opaque colored content.
    rows = []
    for y in range(size):
        row = bytearray(raw[y*(1+4*size)+1:(y+1)*(1+4*size)])
        for i in range(4,len(row)):
            row[i] = (row[i]+row[i-4]) & 255
        rows.append(row)
    assert rows[0][3] == 0
    assert any(row[i+3] == 255 and row[i+2] > row[i+1]+40 for row in rows for i in range(0,len(row),4))

png((root/'favicon.png').read_bytes(),48)
png((root/'apple-touch-icon.png').read_bytes(),180)
ico = (root/'favicon.ico').read_bytes()
assert struct.unpack_from('<HHH',ico) == (0,1,3)
end = 54
for i,size in enumerate((16,32,48)):
    w,h,colors,reserved,planes,bpp,length,offset = struct.unpack_from('<BBBBHHII',ico,6+16*i)
    assert (w,h,colors,reserved,planes,bpp) == (size,size,0,0,1,32)
    assert offset == end
    png(ico[offset:offset+length],size)
    end = offset+length
assert end == len(ico)
print('PASS: PNG and multi-size ICO binary integrity')
