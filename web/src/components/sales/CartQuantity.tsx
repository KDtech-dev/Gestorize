'use client';

import { useEffect, useState } from 'react';
import { InputBase } from '@mui/material';
import { formatQuantity, isValidQuantity, parseQuantity } from '@/lib/quantity';

type Props = { label: string; value: number; max: number; allowsFraction: boolean; disabled: boolean; onChange: (value: number) => void };

export function CartQuantity({ label, value, max, allowsFraction, disabled, onChange }: Props) {
  const [text, setText] = useState(formatQuantity(value));
  useEffect(() => { setText((current) => parseQuantity(current) === value ? current : formatQuantity(value).replace(/\./g, '')); }, [value]);

  function change(next: string) {
    if (!/^\d*[,.]?\d{0,3}$/.test(next)) return;
    setText(next);
    if (isValidQuantity(next, allowsFraction)) onChange(Math.min(max, parseQuantity(next)));
  }

  return <InputBase
    value={text}
    disabled={disabled}
    onChange={(event) => change(event.target.value)}
    onBlur={() => setText(formatQuantity(value).replace(/\./g, ''))}
    inputProps={{ 'aria-label': label, inputMode: allowsFraction ? 'decimal' : 'numeric' }}
    sx={{ width: allowsFraction ? 54 : 34, fontSize: 14, fontWeight: 700, color: 'inherit', '& input': { textAlign: 'center', p: 0 }, '& input.Mui-disabled': { WebkitTextFillColor: 'currentColor' } }}
  />;
}
