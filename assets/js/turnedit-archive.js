		document.addEventListener('DOMContentLoaded', () => {
            const releasesContainer = document.getElementById('releases-container');
            const errorMessageElement = document.getElementById('error-message');
            const apiURL = 'https://api.github.com/repos/turnapps/TurnEdit/releases';

            // エラー表示関数
            const displayError = (message) => {
                releasesContainer.innerHTML = '';
                errorMessageElement.textContent = message;
                errorMessageElement.classList.remove('d-none');
            };

            // GitHub APIからリリースデータを取得
            fetch(apiURL)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    releasesContainer.innerHTML = '';
                    
                    if (data.length === 0) {
                        releasesContainer.innerHTML = '<p class="alert alert-info">Release not found.</p>';
                        return;
                    }

                    // 表の基本構造を作成
                    const table = document.createElement('table');
                    table.classList.add('table', 'table-hover', 'table-bordered');
                    
                    // ヘッダー (thead) を作成
                    const thead = document.createElement('thead');
                    thead.innerHTML = `
                        <tr>
                            <th scope="col">Version</th>
                            <th scope="col">Tag name</th>
                            <th scope="col">Published at</th>
                            <th scope="col">Download</th>
                        </tr>
                    `;

                    // ボディ (tbody) を作成
                    const tbody = document.createElement('tbody');

                    // 各リリースを処理して行を作成
                    data.forEach(release => {
                        const tagName = release.tag_name;
                        const releaseName = release.name || `Version ${tagName}`;
                        const publishedAt = new Date(release.published_at).toLocaleDateString('en-US', {
                            year: 'numeric', month: '2-digit', day: '2-digit'
                        });
                        const isPrerelease = release.prerelease;

                        // ダウンロードリンクの構築
                        const downloadBaseURL = `https://github.com/turnapps/TurnEdit/releases/download/${tagName}`;
                        const setupURL = `${downloadBaseURL}/turnedit-setup.exe`;
                        const portableURL = `${downloadBaseURL}/turnedit-portable-${tagName}.zip`;

                        // バージョン名にバッジを追加
                        let versionDisplay = releaseName;
                        if (isPrerelease) {
                            versionDisplay += ' <span class="badge bg-warning text-dark">Pre-release</span>';
                        }
                        // 最新版を示すロジックを独自に追加する場合は、ここで処理
                        if (data.indexOf(release) === 0 && !isPrerelease && !release.draft) {
                            versionDisplay += ' <span class="badge bg-success">Latest</span>';
                        }

                        // ダウンロードリンクのHTMLを生成
                        const downloadLinks = `
                            <a href="${setupURL}" class="btn btn-sm btn-primary mb-1 me-2" title="Setup">Setup executable</a>
                            <a href="${portableURL}" class="btn btn-sm btn-secondary mb-1" title="Portable version">Portable version</a>
                        `;
                        
                        // 行 (tr) を作成
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${versionDisplay}</td>
                            <td>${tagName}</td>
                            <td>${publishedAt}</td>
                            <td>${downloadLinks}</td>
                        `;
                        
                        tbody.appendChild(row);
                    });

                    // 表をコンテナに追加
                    table.appendChild(thead);
                    table.appendChild(tbody);
                    releasesContainer.appendChild(table);

                })
                .catch(error => {
                    console.error('Failed to get GitHub API. error:', error);
                    displayError(`Failed to display release. error: ${error.message}`);
                });
        });