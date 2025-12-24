class ImageResizeModule {
  constructor(quill) {
    this.quill = quill;
    this.img = null;
    this.handles = [];

    this.quill.root.addEventListener('click', (e) => {
      if (e.target && e.target.tagName === 'IMG') {
        this.showResizer(e.target);
      } else {
        this.hideResizer();
      }
    });

    window.addEventListener('resize', () => this.repositionHandles());
    this.quill.root.addEventListener('scroll', () => this.repositionHandles());
  }

  showResizer(img) {
    if (this.img === img) return;
    this.hideResizer();
    this.img = img;

    // 8方向のハンドル定義
    const positions = [
      { id: 'top-left', cursor: 'nw-resize' },
      { id: 'top-right', cursor: 'ne-resize' },
      { id: 'bottom-left', cursor: 'sw-resize' },
      { id: 'bottom-right', cursor: 'se-resize' },
      { id: 'top-mid', cursor: 'n-resize' },    // 上中央
      { id: 'bottom-mid', cursor: 's-resize' }, // 下中央
      { id: 'left-mid', cursor: 'w-resize' },   // 左中央
      { id: 'right-mid', cursor: 'e-resize' }   // 右中央
    ];

    positions.forEach(pos => {
      const handle = document.createElement('div');
      Object.assign(handle.style, {
        position: 'absolute',
        width: '10px',
        height: '10px',
        backgroundColor: '#007bff',
        border: '1px solid white',
        zIndex: '10000',
        cursor: pos.cursor
      });

      handle.addEventListener('mousedown', (e) => {
        e.stopPropagation();
        this.onMouseDown(e, pos.id);
      });
      
      document.body.appendChild(handle);
      this.handles.push({ el: handle, type: pos.id });
    });

    this.repositionHandles();
  }

  onMouseDown(e, type) {
    e.preventDefault();
    const startX = e.clientX;
    const startY = e.clientY;
    const startWidth = this.img.clientWidth;
    const startHeight = this.img.clientHeight;

    const onMouseMove = (moveEvent) => {
      const deltaX = moveEvent.clientX - startX;
      const deltaY = moveEvent.clientY - startY;

      // 横方向の計算
      if (type.includes('right')) {
        this.img.style.width = `${startWidth + deltaX}px`;
      } else if (type.includes('left')) {
        this.img.style.width = `${startWidth - deltaX}px`;
      }

      // 縦方向の計算
      if (type.includes('bottom')) {
        this.img.style.height = `${startHeight + deltaY}px`;
      } else if (type.includes('top')) {
        this.img.style.height = `${startHeight - deltaY}px`;
      }

      // 4隅（角）の場合は「height: auto」を適用せず、自由変形。
      // もし角の時だけ比率を維持したい場合は、ここで条件分岐を入れます。
      
      this.repositionHandles();
    };

    const onMouseUp = () => {
      document.removeEventListener('mousemove', onMouseMove);
      document.removeEventListener('mouseup', onMouseUp);
    };

    document.addEventListener('mousemove', onMouseMove);
    document.addEventListener('mouseup', onMouseUp);
  }

  repositionHandles() {
    if (!this.img || this.handles.length === 0) return;
    const rect = this.img.getBoundingClientRect();
    const scrollX = window.pageXOffset;
    const scrollY = window.pageYOffset;

    this.handles.forEach(handle => {
      let top, left;
      const midX = rect.left + rect.width / 2;
      const midY = rect.top + rect.height / 2;

      switch (handle.type) {
        case 'top-left':     top = rect.top;    left = rect.left;   break;
        case 'top-right':    top = rect.top;    left = rect.right;  break;
        case 'bottom-left':  top = rect.bottom; left = rect.left;   break;
        case 'bottom-right': top = rect.bottom; left = rect.right;  break;
        case 'top-mid':      top = rect.top;    left = midX;        break;
        case 'bottom-mid':   top = rect.bottom; left = midX;        break;
        case 'left-mid':     top = midY;        left = rect.left;   break;
        case 'right-mid':    top = midY;        left = rect.right;  break;
      }
      handle.el.style.top = `${scrollY + top - 5}px`;
      handle.el.style.left = `${scrollX + left - 5}px`;
    });
  }

  hideResizer() {
    this.handles.forEach(h => h.el.remove());
    this.handles = [];
    this.img = null;
  }
}

Quill.register('modules/imageResize', ImageResizeModule);