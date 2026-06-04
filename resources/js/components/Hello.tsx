import React from 'react';

interface HelloProps {
    name: string;
}

const Hello: React.FC<HelloProps> = ({ name }) => {
    return (
        <div style={{ textAlign: 'center', marginTop: '50px' }}>
            <h1 style={{ color: '#FF2D20', fontFamily: 'sans-serif' }}>
                Laravel + React + TypeScript trong Docker thành công 22! 🚀
            </h1>
            <p>Chào mừng, {name}!</p>
        </div>
    );
};

export default Hello;