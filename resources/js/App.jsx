/** @jsxImportSource react */
import React from 'react';
import { MantineProvider } from '@mantine/core';
import { BrowserRouter, Routes, Route } from 'react-router-dom';
import Home from './Home';
import Result from './Result';

const App = () => {
    return (
        <MantineProvider
            theme={{
                fontFamily: "'Space Grotesk', var(--font-sans)",
                primaryColor: 'violet',
                defaultRadius: 'lg',
                colors: {
                    violet: [
                        '#f3edff',
                        '#d7caff',
                        '#bea4ff',
                        '#a47eff',
                        '#8b58ff',
                        '#713fdb',
                        '#572fb0',
                        '#3e1f86',
                        '#25105d',
                        '#0d0336',
                    ],
                },
            }}
            withCssVariables
        >
            <BrowserRouter>
                <Routes>
                    <Route path="/" element={<Home />} />
                    <Route path="/result" element={<Result />} />
                </Routes>
            </BrowserRouter>
        </MantineProvider>
    );
};

export default App;
