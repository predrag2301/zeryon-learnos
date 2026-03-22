import React from 'react';

interface HeaderProps {
  title: string;
}

export default function Header({ title }: HeaderProps) {
  return (
    <div
      style={{
        display: 'flex',
        alignItems: 'center',
        height: 56,
      }}
    >
      <h1
        style={{
          margin: 0,
          fontSize: 16,
          fontWeight: 600,
          color: '#f1f5f9',
        }}
      >
        {title}
      </h1>
    </div>
  );
}
